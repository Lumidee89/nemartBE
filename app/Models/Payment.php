<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A payment attempt. NEMART never stores card details — only gateway
 * references and the verified result.
 */
class Payment extends Model
{
    use HasUuids;

    protected $fillable = ['order_id', 'provider', 'amount', 'currency', 'authorization_url'];

    protected $hidden = ['gateway_response'];

    protected $attributes = [
        'status' => 'PENDING',
        'gateway_reference' => null,
        'channel' => null,
        'failure_reason' => null,
        'verified_at' => null,
    ];

    protected function casts(): array
    {
        return [
            'status' => PaymentStatus::class,
            'is_duplicate' => 'boolean',
            'amount' => 'decimal:2',
            'gateway_response' => 'array',
            'verified_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Payment $payment) {
            $payment->reference ??= 'PAY-'.Str::upper(Str::random(16));
        });
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }
}
