<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class Ticket extends Model
{
    use HasFactory;

    protected $table = 'tickets';

    public $timestamps = false;

    public const STATUS_PENDING = 'pending';
    public const STATUS_PAID = 'paid';
    public const STATUS_USED = 'used';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_PAID,
        self::STATUS_USED,
        self::STATUS_COMPLETED,
        self::STATUS_CANCELLED,
    ];

    protected $fillable = [
        'ticket_code',
        'booking_id',
        'trip_seat_id',
        'price',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'booking_id' => 'integer',
            'trip_seat_id' => 'integer',
            'price' => 'decimal:2',
        ];
    }

    /**
     * Đơn đặt vé chứa vé này.
     */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    /**
     * Ghế chuyến tương ứng với vé này.
     */
    public function tripSeat(): BelongsTo
    {
        return $this->belongsTo(TripSeat::class, 'trip_seat_id');
    }

    /**
     * Tự động đồng bộ trạng thái vé theo thời gian thực của chuyến xe:
     * 1. Khi đã đến/qua giờ kết thúc chuyến (arrival_time): vé `paid` hoặc `used` -> `completed` (Đã hoàn thành).
     * 2. Khi đã đến/qua giờ xuất phát (departure_time) nhưng chưa kết thúc: vé `paid` -> `used` (Đã lên xe).
     * Dùng Cache ngắn hạn 30 giây nếu không truyền `$force = true`.
     */
    public static function markDepartedTicketsAsUsed(bool $force = false): int
    {
        $cacheKey = 'tickets:departed_sync_lock';

        if (!$force && Cache::has($cacheKey)) {
            return 0;
        }

        $now = Carbon::now();

        $completedCount = self::whereIn('status', ['paid', 'used'])
            ->whereHas('tripSeat.trip', function ($query) use ($now) {
                $query->where('status', '!=', 'cancelled')
                    ->whereNotNull('arrival_time')
                    ->where('arrival_time', '<=', $now);
            })
            ->update(['status' => 'completed']);

        $usedCount = self::where('status', 'paid')
            ->whereHas('tripSeat.trip', function ($query) use ($now) {
                $query->where('status', '!=', 'cancelled')
                    ->where('departure_time', '<=', $now);
            })
            ->update(['status' => 'used']);

        Cache::put($cacheKey, true, now()->addSeconds(30));

        return $completedCount + $usedCount;
    }
}
