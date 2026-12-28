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
     * Tự động giải phóng các ghế đang khóa tạm (locked) nhưng đã hết thời gian giữ chỗ,
     * đồng thời đồng bộ đơn `pending` quá hạn sang `expired` và vé `pending` tương ứng sang `cancelled`.
     */
    public function releaseExpiredLockedSeats(?int $tripId = null): int
    {
        $now = Carbon::now();

        return DB::transaction(function () use ($tripId, $now) {
            $seatQuery = TripSeat::where('status', TripSeat::STATUS_LOCKED)
                ->where('locked_until', '<', $now);

            if ($tripId !== null) {
                $seatQuery->where('trip_id', $tripId);
            }

            $expiredSeatIds = $seatQuery->pluck('id');

            $releasedCount = 0;
            if ($expiredSeatIds->isNotEmpty()) {
                $releasedCount = TripSeat::whereIn('id', $expiredSeatIds)->update([
                    'status' => TripSeat::STATUS_AVAILABLE,
                    'locked_until' => null,
                ]);

                Ticket::whereIn('trip_seat_id', $expiredSeatIds)
                    ->where('status', Ticket::STATUS_PENDING)
                    ->update(['status' => Ticket::STATUS_CANCELLED]);
            }

            $expiredBookingQuery = Booking::where('payment_status', Booking::STATUS_PENDING)
                ->whereNotNull('expired_at')
                ->where('expired_at', '<', $now);

            if ($tripId !== null) {
                $expiredBookingQuery->where('trip_id', $tripId);
            }

            $expiredBookingIds = $expiredBookingQuery->pluck('id');

            if ($expiredBookingIds->isNotEmpty()) {
                Booking::whereIn('id', $expiredBookingIds)
                    ->update(['payment_status' => Booking::STATUS_EXPIRED]);

                Ticket::whereIn('booking_id', $expiredBookingIds)
                    ->where('status', Ticket::STATUS_PENDING)
                    ->update(['status' => Ticket::STATUS_CANCELLED]);

                $seatIdsFromExpiredBookings = Ticket::whereIn('booking_id', $expiredBookingIds)
                    ->pluck('trip_seat_id')
                    ->filter()
                    ->unique();

                if ($seatIdsFromExpiredBookings->isNotEmpty()) {
                    TripSeat::whereIn('id', $seatIdsFromExpiredBookings)
                        ->where('status', TripSeat::STATUS_LOCKED)
                        ->update([
                            'status' => TripSeat::STATUS_AVAILABLE,
                            'locked_until' => null,
                        ]);
                }
            }

            return $releasedCount;
        });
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
