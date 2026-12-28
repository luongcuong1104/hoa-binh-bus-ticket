<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\Trip;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class NotificationService
{
    /**
     * Gửi 1 thông báo vào bảng app_notifications cho người dùng (có chống trùng theo event_key).
     */
    public function notifyUser(
        int $userId,
        string $type,
        string $title,
        string $message,
        ?string $linkUrl = null,
        ?array $data = null,
        ?string $eventKey = null
    ): ?AppNotification {
        if (!Schema::hasTable('app_notifications')) {
            return null;
        }

        if ($eventKey !== null) {
            $existing = AppNotification::where('user_id', $userId)
                ->where('event_key', $eventKey)
                ->first();
            if ($existing) {
                return $existing;
            }
        }

        try {
            return AppNotification::create([
                'user_id' => $userId,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'link_url' => $linkUrl,
                'data' => $data,
                'event_key' => $eventKey,
                'is_read' => false,
                'read_at' => null,
            ]);
        } catch (\Throwable $e) {
            if ($eventKey !== null) {
                return AppNotification::where('user_id', $userId)
                    ->where('event_key', $eventKey)
                    ->first();
            }
            throw $e;
        }
    }

    /**
     * Gửi thông báo cho toàn bộ tài khoản Admin (và tùy chọn Staff) đang hoạt động.
     */
    public function notifyAdmins(
        string $type,
        string $title,
        string $message,
        ?string $linkUrl = null,
        ?array $data = null,
        ?string $eventKeyPrefix = null,
        bool $includeStaff = false
    ): int {
        if (!Schema::hasTable('app_notifications')) {
            return 0;
        }

        $roles = $includeStaff ? ['admin', 'staff'] : ['admin'];
        $recipients = User::whereIn('role', $roles)
            ->where('status', 1)
            ->pluck('id');

        $sent = 0;
        foreach ($recipients as $adminId) {
            $eventKey = $eventKeyPrefix ? "{$eventKeyPrefix}:u{$adminId}" : null;
            $created = $this->notifyUser((int) $adminId, $type, $title, $message, $linkUrl, $data, $eventKey);
            if ($created) {
                $sent++;
            }
        }

        return $sent;
    }

    /**
     * Sinh thông báo trạng thái chuyến xe (Sắp khởi hành, Đã khởi hành, Đã cập bến)
     * cho tất cả khách hàng có đơn đặt vé đã thanh toán trên chuyến.
     */
    public function dispatchTripLifecycleNotifications(): int
    {
        if (!Schema::hasTable('app_notifications')) {
            return 0;
        }

        $now = Carbon::now();
        $createdCount = 0;

        // 1. Sắp khởi hành (trong vòng 30 phút tới)
        $upcomingTrips = Trip::with(['route', 'vehicle'])
            ->where('status', 'open')
            ->where('departure_time', '>', $now)
            ->where('departure_time', '<=', $now->copy()->addMinutes(30))
            ->get();

        foreach ($upcomingTrips as $trip) {
            $bookings = Booking::where('trip_id', $trip->id)
                ->whereNotNull('user_id')
                ->where('payment_status', 'paid')
                ->get(['id', 'user_id', 'booking_code']);

            foreach ($bookings as $booking) {
                $assistantNote = $trip->vehicle?->assistant_phone
                    ? " • SĐT lơ xe: {$trip->vehicle->assistant_phone}"
                    : '';
                $res = $this->notifyUser(
                    (int) $booking->user_id,
                    'trip_upcoming',
                    'Chuyến xe sắp khởi hành lúc ' . $trip->departure_time->format('H:i'),
                    "{$trip->route->origin} ➔ {$trip->route->destination} • Xe {$trip->vehicle->license_plate}{$assistantNote}. Quý khách vui lòng có mặt tại bến trước 15 phút.",
                    route('booking.ticket', $booking->booking_code),
                    ['trip_id' => $trip->id, 'booking_id' => $booking->id, 'booking_code' => $booking->booking_code],
                    "trip_upcoming:booking:{$booking->id}"
                );
                if ($res && $res->wasRecentlyCreated) {
                    $createdCount++;
                }
            }
        }

        // 2. Đã khởi hành (trong vòng 24h gần nhất để tránh quét lại các chuyến quá cũ)
        $departedTrips = Trip::with(['route', 'vehicle'])
            ->where('status', 'departed')
            ->where('departure_time', '>=', $now->copy()->subDay())
            ->where('departure_time', '<=', $now)
            ->get();

        foreach ($departedTrips as $trip) {
            $bookings = Booking::where('trip_id', $trip->id)
                ->whereNotNull('user_id')
                ->where('payment_status', 'paid')
                ->get(['id', 'user_id', 'booking_code']);

            foreach ($bookings as $booking) {
                $assistantNote = $trip->vehicle?->assistant_phone
                    ? " Liên hệ lơ xe: {$trip->vehicle->assistant_phone}."
                    : '';
                $res = $this->notifyUser(
                    (int) $booking->user_id,
                    'trip_departed',
                    'Chuyến xe đã xuất bến lúc ' . $trip->departure_time->format('H:i'),
                    "Xe {$trip->vehicle->license_plate} ({$trip->route->origin} ➔ {$trip->route->destination}) đã khởi hành cho đơn #{$booking->booking_code}.{$assistantNote}",
                    route('booking.ticket', $booking->booking_code),
                    ['trip_id' => $trip->id, 'booking_id' => $booking->id, 'booking_code' => $booking->booking_code],
                    "trip_departed:booking:{$booking->id}"
                );
                if ($res && $res->wasRecentlyCreated) {
                    $createdCount++;
                }
            }
        }

        // 3. Đã cập bến (trong vòng 24h gần nhất)
        $completedTrips = Trip::with(['route', 'vehicle'])
            ->where('status', 'completed')
            ->whereNotNull('arrival_time')
            ->where('arrival_time', '>=', $now->copy()->subDay())
            ->where('arrival_time', '<=', $now)
            ->get();

        foreach ($completedTrips as $trip) {
            $bookings = Booking::where('trip_id', $trip->id)
                ->whereNotNull('user_id')
                ->where('payment_status', 'paid')
                ->get(['id', 'user_id', 'booking_code']);

            foreach ($bookings as $booking) {
                $res = $this->notifyUser(
                    (int) $booking->user_id,
                    'trip_completed',
                    'Chuyến xe đã cập bến ' . $trip->route->destination,
                    "Hành trình đơn #{$booking->booking_code} trên xe {$trip->vehicle->license_plate} đã cập bến lúc {$trip->arrival_time->format('H:i')}. Cảm ơn quý khách!",
                    route('booking.ticket', $booking->booking_code),
                    ['trip_id' => $trip->id, 'booking_id' => $booking->id, 'booking_code' => $booking->booking_code],
                    "trip_completed:booking:{$booking->id}"
                );
                if ($res && $res->wasRecentlyCreated) {
                    $createdCount++;
                }
            }
        }

        return $createdCount;
    }
}
