<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeatTemplate extends Model
{
    use HasFactory;

    protected $table = 'seat_templates';

    public $timestamps = false;

    protected $fillable = [
        'vehicle_id',
        'seat_code',
        'floor',
        'row_num',
        'col_num',
    ];

    protected function casts(): array
    {
        return [
            'vehicle_id' => 'integer',
            'floor' => 'integer',
            'row_num' => 'integer',
            'col_num' => 'integer',
        ];
    }

    /**
     * Phương tiện mà mẫu ghế thuộc về.
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }
}
