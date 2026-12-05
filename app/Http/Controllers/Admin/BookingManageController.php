<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Ticket;
use App\Models\Trip;
use App\Models\TripSeat;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookingManageController extends Controller
{
    public function __construct(protected BookingService $bookingService)
    {
    }

    /**
     * Danh sách đơn đặt vé & Bán vé nhanh.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $paymentStatus = $request->input('payment_status');

        $query = Booking::with(['trip.route', 'trip.vehicle', 'user', 'tickets.tripSeat']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('booking_code', 'like', "%{$search}%")
                    ->orWhere('passenger_name', 'like', "%{$search}%")
                    ->orWhere('passenger_phone', 'like', "%{$search}%");
            });
        }

        if ($paymentStatus) {
            $query->where('payment_status', $paymentStatus);
        }

        $bookings = $query->orderBy('id', 'desc')->paginate(15);
        $trips = Trip::with(['route', 'vehicle', 'tripSeats' => fn($q) => $q->where('status', 'available')])
            ->where('status', 'open')
            ->where('departure_time', '>=', Carbon::now())
            ->orderBy('departure_time', 'asc')
            ->get();

        return view('admin.bookings.index', compact('bookings', 'trips', 'search', 'paymentStatus'));
    }

    /**
     * Bán vé trực tiếp tại quầy (mẫu đơn nhanh).
     */
    public function storeCounterBooking(Request $request)
    {
        $request->validate([
            'trip_id' => 'required|exists:trips,id',
            'passenger_name' => 'required|string|max:100',
            'passenger_phone' => 'required|string|max:15',
            'seat_code' => 'required|string',
        ], [
            'passenger_name.required' => 'Vui lòng nhập tên hành khách.',
            'passenger_phone.required' => 'Vui lòng nhập số điện thoại hành khách.',
            'seat_code.required' => 'Vui lòng chọn ghế ngồi.',
        ]);

        return DB::transaction(function () use ($request) {
            $trip = Trip::findOrFail($request->trip_id);

            $tripSeat = TripSeat::where('trip_id', $trip->id)
                ->where('seat_code', $request->seat_code)
                ->lockForUpdate()
                ->firstOrFail();

            if ($tripSeat->status === 'booked') {
                return back()->with('error', "Ghế {$tripSeat->seat_code} đã có người đặt.");
            }

            $bookingCode = $this->bookingService->generateBookingCode('HB-CT-');
            $ticketCode = $this->bookingService->generateTicketCode('TK-CT-');

            $booking = Booking::create([
                'booking_code' => $bookingCode,
                'user_id' => null,
                'trip_id' => $trip->id,
                'passenger_name' => $request->passenger_name,
                'passenger_phone' => $request->passenger_phone,
                'total_amount' => $trip->ticket_price,
                'payment_method' => 'counter',
                'payment_status' => 'paid',
                'booked_by' => 'staff',
                'expired_at' => null,
            ]);

            $tripSeat->update([
                'status' => 'booked',
                'locked_until' => null,
            ]);

            Ticket::create([
                'ticket_code' => $ticketCode,
                'booking_id' => $booking->id,
                'trip_seat_id' => $tripSeat->id,
                'price' => $trip->ticket_price,
                'status' => 'paid',
            ]);

            return back()->with('success', 'Xuất vé tại quầy thành công!');
        });
    }

    /**
     * Cập nhật trạng thái thanh toán đơn đặt vé.
     */
    public function updateStatus(Request $request, $id)
    {
        $booking = Booking::with('tickets.tripSeat')->findOrFail($id);

        $request->validate([
            'payment_status' => 'required|in:pending,paid,cancelled,expired',
        ]);

        $oldStatus = $booking->payment_status;
        $newStatus = $request->payment_status;

        DB::transaction(function () use ($booking, $oldStatus, $newStatus) {
            $booking->update(['payment_status' => $newStatus]);

            if ($newStatus === 'cancelled' && $oldStatus !== 'cancelled') {
                foreach ($booking->tickets as $ticket) {
                    $ticket->update(['status' => 'cancelled']);
                    if ($ticket->tripSeat) {
                        $ticket->tripSeat->update(['status' => 'available', 'locked_until' => null]);
                    }
                }
            } elseif ($newStatus === 'paid' && $oldStatus !== 'paid') {
                foreach ($booking->tickets as $ticket) {
                    $ticket->update(['status' => 'paid']);
                    if ($ticket->tripSeat) {
                        $ticket->tripSeat->update(['status' => 'booked', 'locked_until' => null]);
                    }
                }
            }
        });

        return back()->with('success', 'Cập nhật trạng thái đơn vé thành công!');
    }
}
