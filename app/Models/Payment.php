<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'order_id', 'snap_token', 'transaction_id', 'payment_type',
        'transaction_status', 'fraud_status', 'gross_amount', 'paid_at', 'payload',
    ];

    protected function casts(): array
    {
        return [
            'paid_at' => 'datetime',
            'payload' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}