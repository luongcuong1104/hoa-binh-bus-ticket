<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    use HasFactory;

    protected $table = 'vehicles';

    public $timestamps = false;

    protected $fillable = [
        'license_plate',
        'vehicle_type',
        'assistant_phone',
        'total_seats',
        'floors',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'total_seats' => 'integer',
            'floors' => 'integer',
            'status' => 'integer',
        ];
    }

    /**
     * Danh sách sơ đồ ghế mẫu của xe.
     */
    public function seatTemplates(): HasMany
    {
        return $this->hasMany(SeatTemplate::class, 'vehicle_id');
    }

    /**
     * Các chuyến xe do xe này thực hiện.
     */
    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class, 'vehicle_id');
    }
}
