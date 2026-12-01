<?php

namespace App\Models;

use App\Enums\QuotationStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Quotation extends Model
{
    use HasUuids;

    protected $fillable = ['rfq_id', 'user_id', 'currency', 'subtotal', 'delivery_fee', 'total', 'valid_until', 'notes', 'terms', 'prepared_by'];

    protected $attributes = ['status' => 'DRAFT', 'currency' => 'NGN', 'subtotal' => '0.00', 'delivery_fee' => '0.00', 'total' => '0.00', 'order_id' => null, 'sent_at' => null, 'responded_at' => null];

    protected function casts(): array
    {
        return [
            'status' => QuotationStatus::class,
            'subtotal' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'total' => 'decimal:2',
            'valid_until' => 'date',
            'sent_at' => 'datetime',
            'responded_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $q) => $q->reference ??= 'QT-'.now()->format('ymd').'-'.Str::upper(Str::random(5)));
    }

    public function rfq(): BelongsTo
    {
        return $this->belongsTo(Rfq::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(QuotationItem::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function preparer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prepared_by');
    }

    public function isExpired(): bool
    {
        return $this->valid_until !== null && $this->valid_until->endOfDay()->isPast();
    }

    public function canBeAccepted(): bool
    {
        return $this->status === QuotationStatus::SENT && ! $this->isExpired();
    }
}
