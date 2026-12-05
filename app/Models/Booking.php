<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    use HasFactory;

    protected $table = 'bookings';

    public $timestamps = false;

    protected $fillable = [
        'booking_code',
        'user_id',
        'trip_id',
        'passenger_name',
        'passenger_phone',
        'total_amount',
        'payment_method',
        'payment_status',
        'booked_by',
        'expired_at',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'trip_id' => 'integer',
            'total_amount' => 'decimal:2',
            'expired_at' => 'datetime',
        ];
    }

    /**
     * Người dùng sở hữu đơn đặt vé (nếu có).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Chuyến xe của đơn đặt vé.
     */
    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class, 'trip_id');
    }

    /**
     * Các vé chi tiết trong đơn đặt vé.
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'booking_id');
    }
}
