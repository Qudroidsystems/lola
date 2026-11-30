<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    public const STATUSES = [
        'pending'    => ['label' => 'Pending',    'color' => 'warning'],
        'processing' => ['label' => 'Processing', 'color' => 'info'],
        'shipped'    => ['label' => 'Shipped',    'color' => 'primary'],
        'delivered'  => ['label' => 'Delivered',  'color' => 'success'],
        'completed'  => ['label' => 'Completed',  'color' => 'success'],
        'cancelled'  => ['label' => 'Cancelled',  'color' => 'danger'],
        'failed'     => ['label' => 'Failed',     'color' => 'danger'],
        'refunded'   => ['label' => 'Refunded',   'color' => 'secondary'],
    ];

    public const PAYMENT_STATUSES = [
        'unpaid'   => ['label' => 'Unpaid',   'color' => 'warning'],
        'pending'  => ['label' => 'Awaiting', 'color' => 'info'],
        'paid'     => ['label' => 'Paid',     'color' => 'success'],
        'failed'   => ['label' => 'Failed',   'color' => 'danger'],
        'refunded' => ['label' => 'Refunded', 'color' => 'secondary'],
    ];

    public const PAYMENT_METHODS = [
        'paystack'      => 'Paystack',
        'stripe'        => 'Stripe',
        'bank_transfer' => 'Bank transfer',
        'cod'           => 'Pay on delivery',
        'pos'           => 'Point of sale',
    ];

    /** Statuses whose stock has been released back to inventory. */
    public const RELEASED_STATUSES = ['cancelled', 'failed', 'refunded'];

    protected $fillable = [
        'order_number', 'user_id', 'subtotal', 'discount', 'tax', 'shipping', 'total', 'currency',
        'base_currency', 'exchange_rate', 'charged_total',
        'status', 'payment_status', 'payment_method', 'payment_intent', 'paid_at', 'stock_restored',
        'name', 'email', 'phone', 'address', 'city', 'state', 'country', 'postal_code', 'notes',
    ];

    protected $casts = [
        'paid_at'        => 'datetime',
        'stock_restored' => 'boolean',
        'subtotal'       => 'decimal:2',
        'total'          => 'decimal:2',
        'shipping'       => 'decimal:2',
        'tax'            => 'decimal:2',
        'discount'       => 'decimal:2',
        'charged_total'  => 'decimal:2',
        'exchange_rate'  => 'float',
    ];

    // ------------------------------------------------------------ currency
    // subtotal/shipping/tax/discount/total are in the BASE currency.
    // `currency` + `charged_total` are what the shopper actually pays.

    public function getBaseCurrencyCodeAttribute(): string
    {
        return strtoupper($this->base_currency ?: \App\Support\Store::currency());
    }

    public function getChargeCurrencyAttribute(): string
    {
        return strtoupper($this->currency ?: $this->base_currency_code);
    }

    public function isForeignCurrency(): bool
    {
        return $this->charge_currency !== $this->base_currency_code;
    }

    /** Amount the gateway must collect, in `currency`. */
    public function chargeAmount(): float
    {
        if ($this->charged_total !== null && (float) $this->charged_total > 0) {
            return (float) $this->charged_total;
        }
        return $this->toCharged($this->total);
    }

    /** Convert one of this order's base amounts at the rate frozen when it was placed. */
    public function toCharged($baseAmount): float
    {
        $rate = (float) ($this->exchange_rate ?: 1);
        return round((float) $baseAmount / ($rate > 0 ? $rate : 1), 2);
    }

    /** Shopper-facing amount (in the currency they paid in). */
    public function money($baseAmount): string
    {
        if ($this->isForeignCurrency() && (float) $baseAmount === (float) $this->total) {
            return \App\Support\Store::format($this->chargeAmount(), $this->charge_currency);
        }
        return \App\Support\Store::format($this->toCharged($baseAmount), $this->charge_currency);
    }

    /** Admin-facing amount (always the base currency). */
    public function baseMoney($baseAmount): string
    {
        return \App\Support\Store::format($baseAmount, $this->base_currency_code);
    }

    protected static function booted(): void
    {
        static::created(function (Order $order) {
            if (!$order->order_number) {
                $order->order_number = 'LL-' . $order->created_at->format('ymd') . '-' . str_pad((string) $order->id, 5, '0', STR_PAD_LEFT);
                $order->saveQuietly();
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function latestPayment()
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function histories()
    {
        return $this->hasMany(OrderStatusHistory::class)->latest();
    }

    public function scopePaid($query)
    {
        return $query->where('payment_status', 'paid');
    }

    /** Orders that count as revenue (paid and not refunded/cancelled). */
    public function scopeRevenue($query)
    {
        return $query->where('payment_status', 'paid')->whereNotIn('status', self::RELEASED_STATUSES);
    }

    public function getReferenceAttribute(): string
    {
        return $this->order_number ?: ('#' . $this->id);
    }

    public function getCustomerNameAttribute(): string
    {
        return $this->name ?: ($this->user->name ?? 'Guest');
    }

    public function getCustomerEmailAttribute(): ?string
    {
        return $this->email ?: ($this->user->email ?? null);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status]['label'] ?? ucfirst((string) $this->status);
    }

    public function getStatusColorAttribute(): string
    {
        return self::STATUSES[$this->status]['color'] ?? 'secondary';
    }

    public function getPaymentStatusLabelAttribute(): string
    {
        return self::PAYMENT_STATUSES[$this->payment_status]['label'] ?? ucfirst((string) $this->payment_status);
    }

    public function getPaymentStatusColorAttribute(): string
    {
        return self::PAYMENT_STATUSES[$this->payment_status]['color'] ?? 'secondary';
    }

    public function getPaymentMethodLabelAttribute(): string
    {
        return self::PAYMENT_METHODS[$this->payment_method] ?? ($this->payment_method ? ucfirst($this->payment_method) : '—');
    }

    /** Kept for older views. */
    public function getStatusBadgeAttribute(): string
    {
        return '<span class="badge bg-' . $this->status_color . '-subtle text-' . $this->status_color . '">' . e($this->status_label) . '</span>';
    }

    public function getPaymentBadgeAttribute(): string
    {
        $c = $this->payment_status_color;
        return '<span class="badge bg-' . $c . '-subtle text-' . $c . '">' . e($this->payment_status_label) . '</span>';
    }

    public function getItemCountAttribute(): int
    {
        return (int) $this->items->sum('quantity');
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    public function canBePaid(): bool
    {
        return !$this->isPaid() && !in_array($this->status, self::RELEASED_STATUSES, true);
    }
}
