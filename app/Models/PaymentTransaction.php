<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentTransaction extends Model
{
    use HasFactory;

    protected $table = 'payment_transactions';

    protected $fillable = [
        'booking_id',
        'gateway',
        'txn_ref',
        'transaction_no',
        'bank_code',
        'amount',
        'response_code',
        'status',
        'payload',
    ];

    protected function casts(): array
    {
        return [
            'booking_id' => 'integer',
            'amount' => 'decimal:2',
            'payload' => 'array',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }
}
