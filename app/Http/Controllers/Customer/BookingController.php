<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Ticket;
use App\Models\Trip;
use App\Models\TripSeat;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    public function __construct(protected BookingService $bookingService)
    {
    }

    /**
     * Bước 3: Xác nhận thông tin hành khách & chọn phương thức thanh toán.
     */
    public function checkout(Request $request)
    {
        $tripId = $request->query('trip_id');
        $seatCodesParam = $request->query('seats');

        if (!$tripId || !$seatCodesParam) {
            return redirect()->route('home')->with('error', 'Vui lòng chọn chuyến xe và vị trí ghế trước khi tiếp tục.');
        }

        $this->bookingService->releaseExpiredLockedSeats((int) $tripId);

        $trip = Trip::with(['route', 'vehicle'])->findOrFail($tripId);

        if ($trip->status !== 'open' || Carbon::parse($trip->departure_time)->lte(Carbon::now())) {
            return redirect()->route('trips.search')
                ->with('error', 'Chuyến xe này đã qua giờ xuất bến hoặc ngừng nhận khách. Vui lòng chọn chuyến xe khác.');
        }

        $seatsArray = array_values(array_filter(array_map('trim', explode(',', $seatCodesParam))));
        $seatCount = count($seatsArray);

        if ($seatCount <= 0) {
            return redirect()->route('trips.show', $trip->id)->with('error', 'Vui lòng chọn ít nhất một vị trí ghế.');
        }

        $totalPrice = $seatCount * $trip->ticket_price;

        return view('user.bookings.checkout', compact('trip', 'seatCodesParam', 'seatsArray', 'seatCount', 'totalPrice'));
    }

    /**
     * Lưu đơn đặt vé vào CSDL và tạm khóa ghế.
     */
    public function store(Request $request)
    {
        $request->validate([
            'trip_id' => 'required|exists:trips,id',
            'passenger_name' => 'required|string|max:100',
            'passenger_phone' => 'required|string|max:15',
            'seats' => 'required|string',
            'payment_method' => 'required|in:online,counter',
        ], [
            'passenger_name.required' => 'Vui lòng nhập họ và tên hành khách.',
            'passenger_phone.required' => 'Vui lòng nhập số điện thoại liên hệ.',
            'seats.required' => 'Vui lòng chọn vị trí ghế.',
            'payment_method.required' => 'Vui lòng chọn phương thức thanh toán.',
        ]);

        $seatsArray = array_values(array_filter(array_map('trim', explode(',', $request->seats))));
        $seatCount = count($seatsArray);

        if ($seatCount <= 0) {
            return back()->with('error', 'Vui lòng chọn ít nhất một vị trí ghế hợp lệ.');
        }

        $this->bookingService->releaseExpiredLockedSeats((int) $request->trip_id);

        return DB::transaction(function () use ($request, $seatsArray, $seatCount) {
            $trip = Trip::where('id', $request->trip_id)->lockForUpdate()->firstOrFail();

            if ($trip->status !== 'open' || Carbon::parse($trip->departure_time)->lte(Carbon::now())) {
                return redirect()->route('trips.search')
                    ->with('error', 'Chuyến xe này đã qua giờ xuất bến hoặc ngừng nhận khách, không thể đặt vé.');
            }

            $tripSeats = TripSeat::where('trip_id', $trip->id)
                ->whereIn('seat_code', $seatsArray)
                ->lockForUpdate()
                ->get();

            foreach ($tripSeats as $ts) {
                if ($ts->status === 'booked' || ($ts->status === 'locked' && $ts->locked_until > Carbon::now())) {
                    return back()->with('error', "Ghế {$ts->seat_code} vừa có người giữ chỗ hoặc đã đặt trước. Vui lòng chọn ghế trống khác.");
                }
            }

            $bookingCode = $this->bookingService->generateBookingCode('HB-');
            $totalAmount = $seatCount * $trip->ticket_price;
            $bookedBy = Auth::user()->isStaff() ? 'staff' : 'customer';

            $isOnline = ($request->payment_method === 'online');
            $lockMinutes = $isOnline ? 15 : 120;
            $expiredAt = Carbon::now()->addMinutes($lockMinutes);

            $booking = Booking::create([
                'booking_code' => $bookingCode,
                'user_id' => Auth::id(),
                'trip_id' => $trip->id,
                'passenger_name' => $request->passenger_name,
                'passenger_phone' => $request->passenger_phone,
                'total_amount' => $totalAmount,
                'payment_method' => $request->payment_method,
                'payment_status' => 'pending',
                'booked_by' => $bookedBy,
                'expired_at' => $expiredAt,
            ]);

            foreach ($tripSeats as $ts) {
                $ts->update([
                    'status' => 'locked',
                    'locked_until' => $expiredAt,
                ]);

                Ticket::create([
                    'ticket_code' => $this->bookingService->generateTicketCode('TK-'),
                    'booking_id' => $booking->id,
                    'trip_seat_id' => $ts->id,
                    'price' => $trip->ticket_price,
                    'status' => 'pending',
                ]);
            }

            if ($isOnline) {
                return redirect()->route('booking.payment', $booking->booking_code);
            }

            return redirect()->route('booking.ticket', $booking->booking_code)
                ->with('success', 'Giữ chỗ thành công!');
        });
    }

    /**
     * Giao diện Cổng thanh toán trực tuyến.
     */
    public function showPaymentGateway($code)
    {
        $booking = Booking::with(['trip.route', 'trip.vehicle', 'tickets.tripSeat'])
            ->where('booking_code', $code)
            ->firstOrFail();

        $this->authorizeBookingAccess($booking);

        if ($booking->payment_status === 'pending' && $booking->expired_at && Carbon::now()->greaterThan($booking->expired_at)) {
            $this->bookingService->cancelBookingAndReleaseSeats($booking);
            return redirect()->route('trips.show', $booking->trip_id)
                ->with('error', 'Đã hết hạn thanh toán!');
        }

        if ($booking->payment_status === 'paid') {
            return redirect()->route('booking.ticket', $booking->booking_code);
        }

        return view('user.bookings.payment', compact('booking'));
    }

    /**
     * Xử lý xác nhận thanh toán trực tuyến.
     */
    public function processPayment(Request $request, $code)
    {
        $booking = Booking::with(['trip', 'tickets.tripSeat'])->where('booking_code', $code)->firstOrFail();

        $this->authorizeBookingAccess($booking);

        if ($booking->payment_status === 'paid') {
            return redirect()->route('booking.ticket', $booking->booking_code);
        }

        if ($booking->trip && ($booking->trip->status !== 'open' || Carbon::parse($booking->trip->departure_time)->lte(Carbon::now()))) {
            if ($booking->payment_status === 'pending') {
                $this->bookingService->cancelBookingAndReleaseSeats($booking);
            }
            return redirect()->route('trips.search')
                ->with('error', 'Chuyến xe này đã qua giờ xuất bến, không thể hoàn tất thanh toán.');
        }

        if ($booking->expired_at && Carbon::now()->greaterThan($booking->expired_at)) {
            $this->bookingService->cancelBookingAndReleaseSeats($booking);
            return redirect()->route('trips.show', $booking->trip_id)
                ->with('error', 'Đã hết hạn thanh toán!');
        }

        $action = $request->input('action', 'success');

        if ($action === 'cancel' || $action === 'fail') {
            $this->bookingService->cancelBookingAndReleaseSeats($booking);
            return redirect()->route('trips.show', $booking->trip_id)
                ->with('error', 'Đã hủy thanh toán!');
        }

        $result = DB::transaction(function () use ($booking) {
            $lockedBooking = Booking::with('tickets.tripSeat')
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedBooking->payment_status !== 'pending') {
                return $lockedBooking->payment_status;
            }

            if ($lockedBooking->expired_at && Carbon::now()->greaterThan($lockedBooking->expired_at)) {
                $this->bookingService->cancelBookingAndReleaseSeats($lockedBooking);
                return 'expired';
            }

            $lockedBooking->update([
                'payment_status' => 'paid',
                'expired_at' => null,
            ]);

            foreach ($lockedBooking->tickets as $ticket) {
                $ticket->update(['status' => 'paid']);
                if ($ticket->tripSeat) {
                    $lockedSeat = \App\Models\TripSeat::whereKey($ticket->trip_seat_id)->lockForUpdate()->first();
                    if ($lockedSeat) {
                        $lockedSeat->update([
                            'status' => 'booked',
                            'locked_until' => null,
                        ]);
                    }
                }
            }

            return 'paid';
        });

        if ($result === 'expired') {
            return redirect()->route('trips.show', $booking->trip_id)
                ->with('error', 'Đã hết hạn thanh toán!');
        }

        if ($result === 'cancelled') {
            return redirect()->route('trips.show', $booking->trip_id)
                ->with('error', 'Đơn đặt vé này đã bị hủy trước đó.');
        }

        return redirect()->route('booking.ticket', $booking->booking_code)
            ->with('success', 'Thanh toán thành công!');
    }

    /**
     * Xem chi tiết Vé điện tử (E-Boarding Pass).
     */
    public function ticket($code)
    {
        $booking = Booking::with(['trip.route', 'trip.vehicle', 'user', 'tickets.tripSeat'])
            ->where('booking_code', $code)
            ->firstOrFail();

        $this->authorizeBookingAccess($booking);

        return view('user.bookings.ticket', compact('booking'));
    }

    /**
     * Kiểm tra quyền sở hữu đơn đặt vé (chống IDOR).
     */
    private function authorizeBookingAccess(Booking $booking): void
    {
        $user = Auth::user();
        if (!$user) {
            abort(403, 'Bạn không có quyền truy cập đơn đặt vé này.');
        }

        if (in_array($user->role, ['admin', 'staff'], true)) {
            return;
        }

        if ((int) $booking->user_id !== (int) $user->id) {
            abort(403, 'Bạn không có quyền truy cập đơn đặt vé này.');
        }
    }

    /**
     * Danh sách vé cá nhân của khách hàng.
     */
    public function myBookings(Request $request)
    {
        Ticket::markDepartedTicketsAsUsed(true);

        $userId = Auth::id();
        $tab = $request->query('tab', 'all'); // all, upcoming, cancelled

        $query = Booking::with([
            'trip.route',
            'trip.vehicle',
            'tickets.tripSeat',
        ])->where('user_id', $userId);

        if ($tab === 'upcoming') {
            $query->where('payment_status', '!=', 'cancelled')
                ->whereHas('trip', fn($q) => $q->where('departure_time', '>=', Carbon::now()));
        } elseif ($tab === 'completed') {
            $query->where('payment_status', 'paid')
                ->whereHas('trip', fn($q) => $q->where('departure_time', '<', Carbon::now()));
        } elseif ($tab === 'cancelled') {
            $query->where('payment_status', 'cancelled');
        }

        $bookings = $query
            ->orderByRaw("
                CASE 
                    WHEN payment_status = 'cancelled' THEN 3
                    WHEN payment_status = 'paid' THEN 1
                    ELSE 2
                END ASC
            ")
            ->orderBy('id', 'desc')
            ->paginate(10)
            ->withQueryString();

        $counts = [
            'all' => Booking::where('user_id', $userId)->count(),
            'upcoming' => Booking::where('user_id', $userId)
                ->where('payment_status', '!=', 'cancelled')
                ->whereHas('trip', fn($q) => $q->where('departure_time', '>=', Carbon::now()))
                ->count(),
            'cancelled' => Booking::where('user_id', $userId)->where('payment_status', 'cancelled')->count(),
        ];

        return view('user.bookings.my-bookings', compact('bookings', 'tab', 'counts'));
    }

    /**
     * Khách hàng hủy vé trước giờ khởi hành ít nhất 2 giờ.
     */
    public function cancel(Request $request, $id)
    {
        $ticketId = $request->input('ticket_id');

        if ($ticketId) {
            $ticket = Ticket::with(['booking', 'tripSeat.trip'])->findOrFail($ticketId);
            $booking = $ticket->booking;

            if ((int) $booking->user_id !== (int) Auth::id() && !Auth::user()->isInternal()) {
                abort(403, 'Bạn không có quyền thực hiện thao tác trên vé này.');
            }

            if ($ticket->status === 'cancelled') {
                return back()->with('info', 'Vé này đã được hủy trước đó.');
            }

            if (in_array($ticket->status, ['used', 'completed'], true)) {
                return back()->with('error', 'Vé đã lên xe hoặc đã hoàn thành chuyến, không thể hủy.');
            }

            $trip = $ticket->tripSeat?->trip ?? $booking->trip;
            $cancellationDeadline = Carbon::parse($trip->departure_time)->subHours(2);

            if (Carbon::now()->greaterThanOrEqualTo($cancellationDeadline)) {
                return back()->with('error', 'Đã quá hạn hủy vé (trước 2 giờ)!');
            }

            DB::transaction(function () use ($ticket, $booking) {
                $ticket->update(['status' => 'cancelled']);

                if ($ticket->tripSeat) {
                    $ticket->tripSeat->update([
                        'status' => 'available',
                        'locked_until' => null,
                    ]);
                }

                $remainingActiveTickets = $booking->tickets()->where('status', '!=', 'cancelled')->count();
                if ($remainingActiveTickets === 0) {
                    $booking->update(['payment_status' => 'cancelled']);
                }
            });

            return back()->with('success', 'Hủy vé thành công!');
        }

        $booking = Booking::with(['trip', 'tickets.tripSeat'])->findOrFail($id);

        if ((int) $booking->user_id !== (int) Auth::id() && !Auth::user()->isInternal()) {
            abort(403, 'Bạn không có quyền hủy đơn vé này.');
        }

        if ($booking->payment_status === 'cancelled') {
            return back()->with('info', 'Đơn vé này đã hủy trước đó.');
        }

        $cancellationDeadline = Carbon::parse($booking->trip->departure_time)->subHours(2);
        if (Carbon::now()->greaterThanOrEqualTo($cancellationDeadline)) {
            return back()->with('error', 'Đã quá hạn hủy vé (trước 2 giờ)!');
        }

        $this->bookingService->cancelBookingAndReleaseSeats($booking);

        return back()->with('success', 'Hủy đơn vé thành công!');
    }
}
