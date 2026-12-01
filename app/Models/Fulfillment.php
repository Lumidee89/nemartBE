<?php

namespace App\Models;

use App\Enums\FulfillmentStatus;
use App\Enums\InventorySource;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An internal fulfillment task. One order splits into one task per
 * inventory source / supplier (PRD §6.3, §6.5).
 */
class Fulfillment extends Model
{
    use HasUuids;

    protected $fillable = ['source', 'supplier_id', 'assigned_to', 'carrier', 'tracking_number', 'notes'];

    protected $attributes = [
        'status' => 'PENDING',
        'carrier' => null,
        'tracking_number' => null,
        'shipped_at' => null,
        'delivered_at' => null,
    ];

    protected function casts(): array
    {
        return [
            'status' => FulfillmentStatus::class,
            'source' => InventorySource::class,
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}
