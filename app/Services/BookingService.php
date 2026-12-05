<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Ticket;
use App\Models\TripSeat;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingService
{
    /**
     * Tự động giải phóng các ghế đang khóa tạm (locked) nhưng đã hết thời gian giữ chỗ.
     */
    public function releaseExpiredLockedSeats(?int $tripId = null): int
    {
        $query = TripSeat::where('status', 'locked')
            ->where('locked_until', '<', Carbon::now());

        if ($tripId !== null) {
            $query->where('trip_id', $tripId);
        }

        return $query->update([
            'status' => 'available',
            'locked_until' => null,
        ]);
    }

    /**
     * Sinh mã đặt vé duy nhất (VD: HB-ABC1234).
     */
    public function generateBookingCode(string $prefix = 'HB-'): string
    {
        do {
            $code = $prefix . strtoupper(Str::random(3)) . random_int(1000, 9999);
        } while (Booking::where('booking_code', $code)->exists());

        return $code;
    }

    /**
     * Sinh mã vé điện tử duy nhất (VD: TK-ABCD1234).
     */
    public function generateTicketCode(string $prefix = 'TK-'): string
    {
        do {
            $code = $prefix . strtoupper(Str::random(4)) . random_int(1000, 9999);
        } while (Ticket::where('ticket_code', $code)->exists());

        return $code;
    }

    /**
     * Hủy đơn đặt vé và giải phóng toàn bộ ghế liên quan về trạng thái trống (available).
     */
    public function cancelBookingAndReleaseSeats(Booking $booking): void
    {
        DB::transaction(function () use ($booking) {
            $booking->update(['payment_status' => 'cancelled']);

            foreach ($booking->tickets as $ticket) {
                $ticket->update(['status' => 'cancelled']);
                if ($ticket->tripSeat) {
                    $ticket->tripSeat->update([
                        'status' => 'available',
                        'locked_until' => null,
                    ]);
                }
            }
        });
    }
}
