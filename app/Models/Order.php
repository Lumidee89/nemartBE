<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Order extends Model
{
    use HasFactory, HasUuids;

    /*
     * status / payment_status are not fillable: they only change through
     * OrderStateMachine and PaymentService.
     */
    protected $fillable = [
        'user_id', 'currency', 'subtotal', 'discount_total', 'delivery_fee', 'total',
        'shipping_address', 'contact_email', 'contact_phone', 'customer_notes',
        'requires_compliance_check', 'reserved_until', 'promotion_id', 'promotion_code', 'quotation_id',
    ];

    protected $attributes = [
        'status' => 'PENDING_PAYMENT',
        'payment_status' => 'PENDING',
        'currency' => 'NGN',
        'discount_total' => '0.00',
        'delivery_fee' => '0.00',
        'refunded_total' => '0.00',
        'requires_compliance_check' => false,
        'promotion_id' => null,
        'promotion_code' => null,
        'quotation_id' => null,
        'paid_at' => null,
        'cancelled_at' => null,
        'delivered_at' => null,
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'total' => 'decimal:2',
            'refunded_total' => 'decimal:2',
            'shipping_address' => 'array',
            'requires_compliance_check' => 'boolean',
            'reserved_until' => 'datetime',
            'paid_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            $order->reference ??= 'NM-'.now()->format('ymd').'-'.Str::upper(Str::random(6));
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function fulfillments(): HasMany
    {
        return $this->hasMany(Fulfillment::class)->orderBy('created_at');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest();
    }

    public function successfulPayment(): HasOne
    {
        // The first payment that settled the order; duplicates (refunded automatically) never count.
        return $this->hasOne(Payment::class)->where('is_duplicate', false)
            ->whereIn('status', [PaymentStatus::SUCCESS, PaymentStatus::PARTIALLY_REFUNDED, PaymentStatus::REFUNDED])->oldest('verified_at');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class)->latest();
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(InventoryReservation::class);
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function promotion(): BelongsTo
    {
        return $this->belongsTo(Promotion::class);
    }

    public function history(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('created_at');
    }

    public function awaitingPayment(): bool
    {
        return $this->status === OrderStatus::PENDING_PAYMENT;
    }

    /** A pending order can be paid only while its stock hold is valid. */
    public function canBePaid(): bool
    {
        return $this->awaitingPayment() && ($this->reserved_until === null || $this->reserved_until->isFuture());
    }

    public function canBeCancelledByCustomer(): bool
    {
        return $this->awaitingPayment();
    }
}
