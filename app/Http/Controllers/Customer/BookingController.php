<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\CancellationRequest;
use App\Models\PaymentTransaction;
use App\Models\Ticket;
use App\Models\Trip;
use App\Models\TripSeat;
use App\Services\BookingService;
use App\Services\NotificationService;
use App\Services\VnPayService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    public function __construct(
        protected BookingService $bookingService,
        protected VnPayService $vnPayService,
        protected NotificationService $notificationService
    ) {}

    /**
     * Bước 3: Xác nhận thông tin hành khách & chọn phương thức thanh toán.
     */
    public function editPassenger(string $code)
    {
        $booking = Booking::where('booking_code', $code)->firstOrFail();
        abort_unless($booking->user_id === Auth::id(), 403);

        return view('user.bookings.edit-passenger', compact('booking'));
    }

    public function updatePassenger(Request $request, string $code)
    {
        $booking = Booking::where('booking_code', $code)->firstOrFail();
        abort_unless($booking->user_id === Auth::id(), 403);

        $data = $request->validate([
            'passenger_name' => 'required|string|max:100',
            'passenger_phone' => 'required|string|max:15',
        ]);

        $booking->update([
            'passenger_name' => trim($data['passenger_name']),
            'passenger_phone' => trim($data['passenger_phone']),
        ]);

        return redirect()->route('booking.ticket', $booking->booking_code)
            ->with('success', 'Đã cập nhật thông tin hành khách.');
    }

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
                    ->with('error', 'Chuyến xe này đã qua giờ
                    xuất bến hoặc ngừng nhận khách, không thể đặt vé.');
            }
            $tripSeats = TripSeat::where('trip_id', $trip->id)
                ->whereIn('seat_code', $seatsArray)
                ->lockForUpdate()
                ->get();
            foreach ($tripSeats as $ts) {
                if (
                    $ts->status === 'booked' ||
                    ($ts->status === 'locked' && $ts->locked_until > Carbon::now())
                ) {
                    return back()->with('error', "Ghế {$ts->seat_code} vừa có người giữ chỗ
                    hoặc đã đặt trước. Vui lòng chọn ghế trống khác.");
                }
            }
            $bookingCode = $this->bookingService->generateBookingCode('HB-');
            $totalAmount = $seatCount * $trip->ticket_price;
            $bookedBy = 'customer';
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

        $result = $this->markBookingAsPaid($booking);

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
     * Khởi tạo giao dịch và chuyển hướng khách sang cổng thanh toán VNPay Sandbox.
     */
    public function redirectToVnPay(Request $request, string $code)
    {
        $booking = Booking::with('trip')->where('booking_code', $code)->firstOrFail();

        $this->authorizeBookingAccess($booking);

        if ($booking->payment_status === 'paid') {
            return redirect()->route('booking.ticket', $booking->booking_code);
        }

        if ($booking->trip && ($booking->trip->status !== 'open'
            || Carbon::parse($booking->trip->departure_time)->lte(Carbon::now()))) {
            if ($booking->payment_status === 'pending') {
                $this->bookingService->cancelBookingAndReleaseSeats($booking);
            }
            return redirect()->route('trips.search')
                ->with('error', 'Chuyến xe này đã qua giờ xuất bến, không thể thanh toán.');
        }

        if ($booking->expired_at && Carbon::now()->greaterThan($booking->expired_at)) {
            $this->bookingService->cancelBookingAndReleaseSeats($booking);
            return redirect()->route('trips.show', $booking->trip_id)
                ->with('error', 'Đã hết hạn giữ chỗ thanh toán!');
        }

        PaymentTransaction::create([
            'booking_id' => $booking->id,
            'gateway' => 'vnpay',
            'txn_ref' => $booking->booking_code,
            'amount' => $booking->total_amount,
            'status' => 'pending',
        ]);

        $returnUrl = (string) (config('services.vnpay.return_url') ?: route('booking.vnpay.return'));
        $paymentUrl = $this->vnPayService->createPaymentUrl($booking, (string) $request->ip(), $returnUrl);

        return redirect()->away($paymentUrl);
    }

    /**
     * Tiếp nhận kết quả trả về từ cổng VNPay trên trình duyệt (Return URL).
     */
    public function vnpayReturn(Request $request)
    {
        $params = $request->query();
        if (!$this->vnPayService->verifySignature($params)) {
            return redirect()->route('booking.my-bookings')
                ->with('error', 'Chữ ký xác thực từ VNPay không hợp lệ.');
        }
        $bookingCode = (string) ($params['vnp_TxnRef'] ?? '');
        $booking = Booking::with(['trip', 'tickets.tripSeat'])
            ->where('booking_code', $bookingCode)
            ->firstOrFail();
        $this->authorizeBookingAccess($booking);
        $paidAmount = (int) round(((float) ($params['vnp_Amount'] ?? 0)) / 100);
        $expectedAmount = (int) round((float) $booking->total_amount);
        if ($paidAmount !== $expectedAmount) {
            return redirect()->route('booking.payment', $booking->booking_code)
                ->with('error', 'Số tiền thanh toán không khớp với giá trị đơn vé.');
        }
        $responseCode = (string) ($params['vnp_ResponseCode'] ?? '');
        $transactionStatus = (string) ($params['vnp_TransactionStatus'] ?? '');
        if ($responseCode === '00' && $transactionStatus === '00') {
            $result = $this->markBookingAsPaid($booking, $params);
            if ($result === 'expired') {
                return redirect()->route('trips.show', $booking->trip_id)
                    ->with('error', 'Đơn đặt vé đã hết hạn giữ chỗ trước khi thanh toán hoàn tất.');
            }
            return redirect()->route('booking.ticket', $booking->booking_code)
                ->with('success', 'Thanh toán qua VNPay thành công!');
        }
        PaymentTransaction::create([
            'booking_id' => $booking->id,
            'gateway' => 'vnpay',
            'txn_ref' => $booking->booking_code,
            'transaction_no' => $params['vnp_TransactionNo'] ?? null,
            'bank_code' => $params['vnp_BankCode'] ?? null,
            'amount' => $paidAmount,
            'response_code' => $responseCode,
            'status' => 'failed',
            'payload' => $params,
        ]);
        return redirect()->route('booking.payment', $booking->booking_code)
            ->with('warning', 'Giao dịch VNPay chưa hoàn tất hoặc đã bị hủy. Bạn có thể thử lại hoặc hủy giữ chỗ.');
    }

    /**
     * IPN Webhook nhận thông báo giao dịch ngầm từ máy chủ VNPay.
     */
    public function vnpayIpn(Request $request)
    {
        $params = $request->query();

        if (!$this->vnPayService->verifySignature($params)) {
            return response()->json(['RspCode' => '97', 'Message' => 'Invalid signature']);
        }

        $booking = Booking::with(['trip', 'tickets.tripSeat'])
            ->where('booking_code', (string) ($params['vnp_TxnRef'] ?? ''))
            ->first();

        if (!$booking) {
            return response()->json(['RspCode' => '01', 'Message' => 'Order not found']);
        }

        $paidAmount = (int) round(((float) ($params['vnp_Amount'] ?? 0)) / 100);
        $expectedAmount = (int) round((float) $booking->total_amount);

        if ($paidAmount !== $expectedAmount) {
            return response()->json(['RspCode' => '04', 'Message' => 'Invalid amount']);
        }

        if ($booking->payment_status === 'paid') {
            return response()->json(['RspCode' => '02', 'Message' => 'Order already confirmed']);
        }

        $responseCode = (string) ($params['vnp_ResponseCode'] ?? '');
        $transactionStatus = (string) ($params['vnp_TransactionStatus'] ?? '');

        if ($responseCode === '00' && $transactionStatus === '00') {
            $this->markBookingAsPaid($booking, $params);
        } else {
            PaymentTransaction::create([
                'booking_id' => $booking->id,
                'gateway' => 'vnpay',
                'txn_ref' => $booking->booking_code,
                'transaction_no' => $params['vnp_TransactionNo'] ?? null,
                'bank_code' => $params['vnp_BankCode'] ?? null,
                'amount' => $paidAmount,
                'response_code' => $responseCode,
                'status' => 'failed',
                'payload' => $params,
            ]);
        }

        return response()->json(['RspCode' => '00', 'Message' => 'Confirm Success']);
    }

    /**
     * Chốt trạng thái đơn đặt vé sang Đã thanh toán an toàn với lockForUpdate.
     */
    private function markBookingAsPaid(Booking $booking, ?array $vnpPayload = null): string
    {
        return DB::transaction(function () use ($booking, $vnpPayload) {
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

            $updateData = [
                'payment_status' => 'paid',
                'expired_at' => null,
            ];
            if ($vnpPayload !== null) {
                $updateData['payment_method'] = 'vnpay';
            }
            $lockedBooking->update($updateData);

            foreach ($lockedBooking->tickets as $ticket) {
                $ticket->update(['status' => 'paid']);
                if ($ticket->tripSeat) {
                    $lockedSeat = TripSeat::whereKey($ticket->trip_seat_id)->lockForUpdate()->first();
                    if ($lockedSeat) {
                        $lockedSeat->update([
                            'status' => 'booked',
                            'locked_until' => null,
                        ]);
                    }
                }
            }

            if ($vnpPayload !== null) {
                PaymentTransaction::create([
                    'booking_id' => $lockedBooking->id,
                    'gateway' => 'vnpay',
                    'txn_ref' => $lockedBooking->booking_code,
                    'transaction_no' => $vnpPayload['vnp_TransactionNo'] ?? null,
                    'bank_code' => $vnpPayload['vnp_BankCode'] ?? null,
                    'amount' => $lockedBooking->total_amount,
                    'response_code' => $vnpPayload['vnp_ResponseCode'] ?? '00',
                    'status' => 'success',
                    'payload' => $vnpPayload,
                ]);
            }

            return 'paid';
        });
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
        session(['active_workspace' => 'customer']);
        Ticket::markDepartedTicketsAsUsed(true);

        $userId = Auth::id();
        $tab = $request->query('tab', 'all'); // all, upcoming, cancelled

        $query = Booking::with([
            'trip.route',
            'trip.vehicle',
            'tickets.tripSeat',
            'latestCancellationRequest',
        ])->where('user_id', $userId)->where('booked_by', 'customer');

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
            'all' => Booking::where('user_id', $userId)->where('booked_by', 'customer')->count(),
            'upcoming' => Booking::where('user_id', $userId)->where('booked_by', 'customer')
                ->where('payment_status', '!=', 'cancelled')
                ->whereHas('trip', fn($q) => $q->where('departure_time', '>=', Carbon::now()))
                ->count(),
            'cancelled' => Booking::where('user_id', $userId)->where('booked_by', 'customer')->where('payment_status', 'cancelled')->count(),
        ];

        $mapService = app(\App\Services\RouteMapService::class);
        $bookingMapPayloads = $bookings->getCollection()
            ->filter(fn($b) => $b->trip && $b->trip->route)
            ->mapWithKeys(fn($b) => [$b->id => $mapService->buildTripPayload($b->trip, $b->booking_code)]);

        return view('user.bookings.my-bookings', compact('bookings', 'tab', 'counts', 'bookingMapPayloads'));
    }

    /**
     * Khách hàng hủy vé trực tiếp khi chuyến xe chưa xuất bến và còn ít nhất 10 phút trước giờ khởi hành.
     */
    public function cancel(Request $request, $id)
    {
        Trip::syncLifecycleStatuses();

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
                return back()->with('error', 'Vé đã lên xe hoặc đã hoàn thành chuyến, không thể hủy trực tiếp.');
            }

            $trip = $ticket->tripSeat?->trip ?? $booking->trip;
            if (!$trip) {
                return back()->with('error', 'Vé không đủ điều kiện hủy.');
            }

            $selfCancelDeadline = Carbon::parse($trip->departure_time)->subMinutes(10);
            if ($trip->status !== 'open' || Carbon::now()->gt($selfCancelDeadline)) {
                if ($booking->payment_status === 'paid') {
                    return back()
                        ->with('error', 'Đã hết thời hạn tự hủy vé (dưới 10 phút trước giờ khởi hành hoặc chuyến đã xuất bến). Vui lòng gửi yêu cầu hủy vé và hoàn tiền.')
                        ->with('open_request_cancel_code', $booking->booking_code);
                }

                return back()->with('error', 'Đã hết thời hạn tự hủy vé (dưới 10 phút trước giờ khởi hành hoặc chuyến đã xuất bến).');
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

        if ($booking->tickets->whereIn('status', ['used', 'completed'])->isNotEmpty()) {
            return back()->with('error', 'Vé đã lên xe hoặc đã hoàn thành chuyến, không thể hủy trực tiếp.');
        }

        $trip = $booking->trip;
        if (!$trip) {
            return back()->with('error', 'Đơn vé không đủ điều kiện hủy.');
        }

        $selfCancelDeadline = Carbon::parse($trip->departure_time)->subMinutes(10);
        if ($trip->status !== 'open' || Carbon::now()->gt($selfCancelDeadline)) {
            if ($booking->payment_status === 'paid') {
                return back()
                    ->with('error', 'Đã hết thời hạn tự hủy vé (dưới 10 phút trước giờ khởi hành hoặc chuyến đã xuất bến). Vui lòng gửi yêu cầu hủy vé và hoàn tiền.')
                    ->with('open_request_cancel_code', $booking->booking_code);
            }

            return back()->with('error', 'Đã hết thời hạn tự hủy vé (dưới 10 phút trước giờ khởi hành hoặc chuyến đã xuất bến).');
        }

        $this->bookingService->cancelBookingAndReleaseSeats($booking);

        return back()->with('success', 'Hủy vé thành công!');
    }

    /**
     * Khách hàng gửi yêu cầu hủy vé và hoàn tiền khi còn dưới 10 phút trước giờ khởi hành hoặc chuyến xe đã xuất bến.
     */
    public function requestCancellation(Request $request, string $code)
    {
        Trip::syncLifecycleStatuses();

        $booking = Booking::with(['trip.route', 'latestCancellationRequest'])
            ->where('booking_code', $code)
            ->firstOrFail();

        if ((int) $booking->user_id !== (int) Auth::id()) {
            abort(403, 'Bạn không có quyền gửi yêu cầu hủy cho đơn vé này.');
        }

        $reasonOptionsMap = [
            'missed_bus' => 'Lỡ chuyến xe / Đến bến muộn',
            'forgot_time' => 'Quên giờ khởi hành',
            'urgent_work' => 'Bận việc đột xuất không kịp lên xe',
            'health_or_personal' => 'Sự cố sức khỏe hoặc phương tiện cá nhân',
            'other' => 'Lý do khác',
        ];

        $validated = $request->validate([
            'reason_option' => 'nullable|in:missed_bus,forgot_time,urgent_work,health_or_personal,other',
            'reason_custom' => 'required_if:reason_option,other|nullable|string|min:5|max:500',
            'reason' => 'required_without:reason_option|nullable|string|min:5|max:500',
            'refund_method' => 'nullable|in:cash_counter,bank_transfer',
            'bank_name' => 'nullable|string|max:100',
            'bank_account_number' => 'nullable|string|max:50',
            'bank_account_holder' => 'nullable|string|max:120',
            'refund_bank_info' => 'nullable|string|max:255',
        ], [
            'reason_option.in' => 'Lý do hủy đơn không hợp lệ.',
            'reason_custom.required_if' => 'Vui lòng nhập lý do hủy đơn chi tiết.',
            'reason_custom.min' => 'Lý do hủy đơn cần có ít nhất 5 ký tự.',
            'reason.required_without' => 'Vui lòng chọn hoặc nhập lý do yêu cầu hủy đơn.',
            'reason.min' => 'Lý do hủy đơn cần có ít nhất 5 ký tự.',
            'reason.max' => 'Lý do hủy đơn tối đa 500 ký tự.',
            'refund_method.in' => 'Phương thức hoàn tiền không hợp lệ.',
            'refund_bank_info.max' => 'Thông tin tài khoản hoàn tiền tối đa 255 ký tự.',
        ]);

        $refundMethod = $validated['refund_method'] ?? (filled($validated['refund_bank_info'] ?? null) ? 'bank_transfer' : 'cash_counter');

        if ($refundMethod === 'bank_transfer' && !filled($validated['refund_bank_info'] ?? null)) {
            $request->validate([
                'bank_name' => 'required|string|max:100',
                'bank_account_number' => 'required|string|max:50',
                'bank_account_holder' => 'required|string|max:120',
            ], [
                'bank_name.required' => 'Vui lòng nhập tên ngân hàng nhận hoàn tiền.',
                'bank_account_number.required' => 'Vui lòng nhập số tài khoản ngân hàng.',
                'bank_account_holder.required' => 'Vui lòng nhập tên chủ tài khoản.',
            ]);
        }

        if ($booking->payment_status === 'cancelled') {
            return back()->with('info', 'Đơn vé này đã được hủy trước đó.');
        }

        if ($booking->payment_status !== 'paid') {
            return back()->with('error', 'Chỉ các đơn vé đã thanh toán mới có thể gửi yêu cầu hủy hoàn tiền.');
        }

        $trip = $booking->trip;
        if ($trip && $trip->status === 'open' && Carbon::now()->lte(Carbon::parse($trip->departure_time)->subMinutes(10))) {
            return back()->with('info', 'Chuyến xe còn ít nhất 10 phút trước giờ khởi hành, bạn có thể tự hủy vé trực tiếp.');
        }

        $hasActiveOrApproved = CancellationRequest::where('booking_id', $booking->id)
            ->whereIn('status', ['pending', 'approved'])
            ->exists();

        if ($hasActiveOrApproved) {
            return back()->with('info', 'Đơn vé này đã có yêu cầu hủy đang chờ duyệt hoặc đã được chấp nhận.');
        }

        $reasonOption = $validated['reason_option'] ?? null;
        if ($reasonOption === 'other') {
            $finalReason = trim((string) $validated['reason_custom']);
        } elseif ($reasonOption && isset($reasonOptionsMap[$reasonOption])) {
            $finalReason = $reasonOptionsMap[$reasonOption];
        } else {
            $finalReason = trim((string) ($validated['reason'] ?? ''));
        }

        $refundBankInfo = null;
        if ($refundMethod === 'bank_transfer') {
            if (filled($validated['refund_bank_info'] ?? null)) {
                $refundBankInfo = trim((string) $validated['refund_bank_info']);
            } else {
                $bankName = trim((string) $request->input('bank_name', ''));
                $accNum = trim((string) $request->input('bank_account_number', ''));
                $accHolder = mb_strtoupper(trim((string) $request->input('bank_account_holder', '')), 'UTF-8');
                $refundBankInfo = "{$bankName} - {$accNum} - {$accHolder}";
            }
        }

        $cancelRequest = CancellationRequest::create([
            'booking_id' => $booking->id,
            'user_id' => Auth::id(),
            'reason' => $finalReason,
            'refund_method' => $refundMethod,
            'refund_bank_info' => $refundBankInfo,
            'status' => 'pending',
        ]);

        $routeLabel = $trip?->route
            ? "{$trip->route->origin} → {$trip->route->destination}"
            : 'Chuyến xe';

        $this->notificationService->notifyAdmins(
            type: 'cancellation_request',
            title: "Yêu cầu hủy đơn #{$booking->booking_code}",
            message: "Khách hàng {$booking->passenger_name} ({$booking->passenger_phone}) vừa gửi yêu cầu hủy đơn {$booking->booking_code} ({$routeLabel}). Lý do: {$cancelRequest->reason}",
            linkUrl: route('admin.cancellation_requests.index', [
                'status' => 'pending',
                'search' => $booking->booking_code,
            ]),
            data: [
                'cancellation_request_id' => $cancelRequest->id,
                'booking_id' => $booking->id,
                'booking_code' => $booking->booking_code,
            ],
            eventKeyPrefix: "cancel_req:{$cancelRequest->id}"
        );

        return back()->with('success', 'Đã gửi yêu cầu hủy đơn thành công! Quản trị viên sẽ xem xét và phản hồi cho bạn.');
    }
}
