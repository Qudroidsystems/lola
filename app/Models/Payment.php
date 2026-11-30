<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id', 'customer_id', 'user_id', 'payment_method', 'transaction_id', 'reference',
        'amount', 'base_amount', 'currency', 'status', 'channel', 'gateway_response', 'paid_at',
    ];

    protected $casts = [
        'paid_at' => 'datetime',
        'amount'  => 'decimal:2',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getStatusColorAttribute(): string
    {
        return match (strtolower((string) $this->status)) {
            'success', 'paid' => 'success',
            'failed', 'abandoned' => 'danger',
            'refunded' => 'secondary',
            default => 'warning',
        };
    }

    public function getMethodLabelAttribute(): string
    {
        return Order::PAYMENT_METHODS[$this->payment_method] ?? ucfirst((string) $this->payment_method);
    }
}
