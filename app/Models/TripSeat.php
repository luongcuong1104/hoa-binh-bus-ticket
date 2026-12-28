<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TripSeat extends Model
{
    use HasFactory;

    protected $table = 'trip_seats';

    public $timestamps = false;

    public const STATUS_AVAILABLE = 'available';
    public const STATUS_LOCKED = 'locked';
    public const STATUS_BOOKED = 'booked';

    public const STATUSES = [
        self::STATUS_AVAILABLE,
        self::STATUS_LOCKED,
        self::STATUS_BOOKED,
    ];

    protected $fillable = [
        'trip_id',
        'seat_code',
        'floor',
        'status',
        'locked_until',
    ];

    protected function casts(): array
    {
        return [
            'trip_id' => 'integer',
            'floor' => 'integer',
            'locked_until' => 'datetime',
        ];
    }

    /**
     * Chuyến xe mà ghế này thuộc về.
     */
    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class, 'trip_id');
    }

    /**
     * Các vé đã phát hành liên kết với ghế chuyến này.
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'trip_seat_id');
    }
}
