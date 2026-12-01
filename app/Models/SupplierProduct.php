<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierProduct extends Model
{
    use HasUuids;

    protected $fillable = [
        'supplier_id', 'product_id', 'supplier_sku', 'procurement_cost', 'currency',
        'lead_time_days', 'available_quantity', 'image_use_authorized', 'spec_use_authorized',
        'availability_verified_at', 'verified_by', 'fulfillment_arrangement',
    ];

    protected function casts(): array
    {
        return [
            'procurement_cost' => 'decimal:2',
            'image_use_authorized' => 'boolean',
            'spec_use_authorized' => 'boolean',
            'availability_verified_at' => 'datetime',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
