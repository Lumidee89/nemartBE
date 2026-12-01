<?php

namespace App\Models;

use App\Enums\ProcurementStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** A purchase from a supplier, optionally tied to a customer order's fulfillment (PRD §6.6). */
class ProcurementRecord extends Model
{
    use HasUuids;

    protected $fillable = [
        'supplier_id', 'product_id', 'order_id', 'fulfillment_id', 'description', 'quantity',
        'unit_cost', 'currency', 'supplier_reference', 'expected_at', 'notes', 'created_by',
    ];

    protected $attributes = ['status' => 'DRAFT', 'currency' => 'NGN', 'ordered_at' => null, 'received_at' => null];

    protected function casts(): array
    {
        return [
            'status' => ProcurementStatus::class,
            'unit_cost' => 'decimal:2',
            'expected_at' => 'date',
            'ordered_at' => 'datetime',
            'received_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $r) => $r->reference ??= 'PO-'.now()->format('ymd').'-'.Str::upper(Str::random(5)));
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function fulfillment(): BelongsTo
    {
        return $this->belongsTo(Fulfillment::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
