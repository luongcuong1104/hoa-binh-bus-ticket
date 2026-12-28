<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Route extends Model
{
    use HasFactory;

    protected $table = 'routes';

    public $timestamps = false;

    protected $fillable = [
        'origin',
        'destination',
        'distance_km',
        'duration_minutes',
        'base_price',
        'status',
        'path_coordinates',
    ];

    protected function casts(): array
    {
        return [
            'distance_km' => 'integer',
            'duration_minutes' => 'integer',
            'base_price' => 'decimal:2',
            'status' => 'integer',
            'path_coordinates' => 'array',
        ];
    }

    /**
     * Các chuyến xe chạy trên tuyến đường này.
     */
    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class, 'route_id');
    }
}
