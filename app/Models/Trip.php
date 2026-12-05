<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
}
