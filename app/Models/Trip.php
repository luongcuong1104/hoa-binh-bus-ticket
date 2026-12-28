<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class Trip extends Model
{
    use HasFactory;

    protected $table = 'trips';

    public $timestamps = false;

    protected $fillable = [
        'route_id',
        'vehicle_id',
        'departure_time',
        'arrival_time',
        'ticket_price',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'route_id' => 'integer',
            'vehicle_id' => 'integer',
            'departure_time' => 'datetime',
            'arrival_time' => 'datetime',
            'ticket_price' => 'decimal:2',
        ];
    }

    /**
     * Tuyến đường của chuyến xe.
     */
    public function route(): BelongsTo
    {
        return $this->belongsTo(Route::class, 'route_id');
    }

    /**
     * Phương tiện xe khách thực hiện chuyến.
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    /**
     * Danh sách ghế của chuyến xe.
     */
    public function tripSeats(): HasMany
    {
        return $this->hasMany(TripSeat::class, 'trip_id');
    }

    /**
     * Danh sách đơn đặt vé thuộc chuyến xe.
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'trip_id');
    }

    /**
     * Tự động đồng bộ trạng thái chuyến xe theo thời gian thực:
     * 1. Khi đã đến/qua giờ kết thúc (arrival_time): `open` hoặc `departed` -> `completed` (Đã hoàn thành).
     * 2. Khi đã đến/qua giờ xuất bến (departure_time) nhưng chưa kết thúc: `open` -> `departed` (Đã xuất bến).
     */
    public static function syncLifecycleStatuses(bool $force = false): int
    {
        $cacheKey = 'trips:lifecycle_sync_lock';

        if (!$force && Cache::has($cacheKey)) {
            return 0;
        }

        $now = Carbon::now();

        $completedCount = self::whereIn('status', ['open', 'departed'])
            ->whereNotNull('arrival_time')
            ->where('arrival_time', '<=', $now)
            ->update(['status' => 'completed']);

        $departedCount = self::where('status', 'open')
            ->where('departure_time', '<=', $now)
            ->update(['status' => 'departed']);

        try {
            app(\App\Services\NotificationService::class)->dispatchTripLifecycleNotifications();
        } catch (\Throwable $e) {
            // Không làm gián đoạn luồng hiển thị nếu bảng thông báo chưa sẵn sàng.
        }

        Cache::put($cacheKey, true, now()->addSeconds(30));

        return $completedCount + $departedCount;
    }
}
