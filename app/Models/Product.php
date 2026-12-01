<?php

namespace App\Models;

use App\Enums\AvailabilityStatus;
use App\Enums\ComplianceStatus;
use App\Enums\FulfillmentMethod;
use App\Enums\InventorySource;
use App\Enums\PublicationStatus;
use App\Enums\RegulatoryClass;
use App\Enums\ReviewStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'sku', 'name', 'slug', 'short_description', 'description',
        'category_id', 'brand_id', 'model',
        'source', 'supplier_id', 'fulfillment_method',
        'cost_price', 'price', 'compare_at_price', 'currency',
        'low_stock_threshold', 'availability', 'lead_time_days',
        'warranty_months', 'warranty_terms',
        'regulatory_class',
        'is_featured', 'badge',
    ];

    /*
     * Deliberately NOT fillable — these are owned by workflow services:
     * stock_quantity / reserved_quantity (InventoryService),
     * compliance_status (ProductApprovalService),
     * publication_status / published_at (ProductPublisher).
     */

    /** Mirrors the DB defaults so new instances are complete before refresh. */
    protected $attributes = [
        'source' => 'NEMTEK_OWNED',
        'fulfillment_method' => 'NEMTEK_WAREHOUSE',
        'cost_price' => '0.00',
        'currency' => 'NGN',
        'stock_quantity' => 0,
        'reserved_quantity' => 0,
        'low_stock_threshold' => 5,
        'availability' => 'UNVERIFIED',
        'lead_time_days' => null,
        'regulatory_class' => 'STANDARD',
        'compliance_status' => 'NOT_REQUIRED',
        'publication_status' => 'DRAFT',
        'published_at' => null,
        'is_featured' => false,
        'badge' => null,
        'rating_average' => '0.00',
        'rating_count' => 0,
        'deleted_at' => null,
    ];

    protected function casts(): array
    {
        return [
            'cost_price' => 'decimal:2',
            'price' => 'decimal:2',
            'compare_at_price' => 'decimal:2',
            'rating_average' => 'decimal:2',
            'stock_quantity' => 'integer',
            'reserved_quantity' => 'integer',
            'low_stock_threshold' => 'integer',
            'lead_time_days' => 'integer',
            'warranty_months' => 'integer',
            'is_featured' => 'boolean',
            'published_at' => 'datetime',
            'source' => InventorySource::class,
            'availability' => AvailabilityStatus::class,
            'fulfillment_method' => FulfillmentMethod::class,
            'regulatory_class' => RegulatoryClass::class,
            'compliance_status' => ComplianceStatus::class,
            'publication_status' => PublicationStatus::class,
        ];
    }

    /* ---------------------------------------------------------------- */
    /* Relationships */
    /* ---------------------------------------------------------------- */

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderByDesc('is_primary')->orderBy('sort_order');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->orderByDesc('is_primary')->orderBy('sort_order');
    }

    public function specifications(): HasMany
    {
        return $this->hasMany(ProductSpecification::class)->orderBy('sort_order');
    }

    public function supplierProducts(): HasMany
    {
        return $this->hasMany(SupplierProduct::class);
    }

    public function inventoryMovements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class)->latest('created_at');
    }

    public function regulatoryDocuments(): HasMany
    {
        return $this->hasMany(RegulatoryDocument::class);
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(ProductApproval::class)->latest('created_at');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function approvedReviews(): HasMany
    {
        return $this->reviews()->where('status', ReviewStatus::APPROVED)->latest();
    }

    /* ---------------------------------------------------------------- */
    /* Scopes */
    /* ---------------------------------------------------------------- */

    /** Products customers are allowed to see in the storefront. */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('publication_status', PublicationStatus::PUBLISHED)
            ->where(function (Builder $q) {
                $q->where('regulatory_class', RegulatoryClass::STANDARD)
                    ->orWhere('compliance_status', ComplianceStatus::APPROVED);
            });
    }

    /** Regulated products awaiting a compliance decision. */
    public function scopeAwaitingCompliance(Builder $query): Builder
    {
        return $query->where('regulatory_class', '!=', RegulatoryClass::STANDARD)
            ->where('compliance_status', ComplianceStatus::PENDING_REVIEW);
    }

    /* ---------------------------------------------------------------- */
    /* Business rules */
    /* ---------------------------------------------------------------- */

    public function availableQuantity(): int
    {
        return max(0, $this->stock_quantity - $this->reserved_quantity);
    }

    public function isComplianceCleared(): bool
    {
        return ! $this->regulatory_class->requiresApproval()
            || $this->compliance_status === ComplianceStatus::APPROVED;
    }

    /**
     * Reasons this product cannot be bought right now. Empty array = purchasable.
     * This is the single source of truth used by web, API and checkout.
     *
     * @return list<string>
     */
    public function purchaseBlockers(int $quantity = 1): array
    {
        $blockers = [];

        if ($this->trashed() || $this->publication_status !== PublicationStatus::PUBLISHED) {
            $blockers[] = 'This product is not currently listed.';
        }

        if (! $this->isComplianceCleared()) {
            $blockers[] = 'This product requires compliance approval before it can be purchased.';
        }

        if (! $this->availability->isSellable()) {
            $blockers[] = match ($this->availability) {
                AvailabilityStatus::UNVERIFIED => 'Availability for this product has not been verified.',
                AvailabilityStatus::DISCONTINUED => 'This product has been discontinued.',
                default => 'This product is out of stock.',
            };
        } elseif ($this->availability->isStockBound() && $quantity > $this->availableQuantity()) {
            $blockers[] = $this->availableQuantity() > 0
                ? "Only {$this->availableQuantity()} unit(s) available."
                : 'This product is out of stock.';
        }

        if ((float) $this->price <= 0) {
            $blockers[] = 'This product has no valid price.';
        }

        return $blockers;
    }

    public function isPurchasable(int $quantity = 1): bool
    {
        return $this->purchaseBlockers($quantity) === [];
    }

    /** Availability derived from stock levels, respecting manual statuses. */
    public function deriveAvailability(): AvailabilityStatus
    {
        if ($this->availability?->isManual()) {
            return $this->availability;
        }

        $available = $this->availableQuantity();

        if ($available <= 0) {
            return $this->lead_time_days !== null
                ? AvailabilityStatus::AVAILABLE_ON_ORDER
                : AvailabilityStatus::OUT_OF_STOCK;
        }

        return $available <= $this->low_stock_threshold
            ? AvailabilityStatus::LOW_STOCK
            : AvailabilityStatus::IN_STOCK;
    }

    public function marginPercent(): ?float
    {
        $price = (float) $this->price;

        return $price > 0 ? round((($price - (float) $this->cost_price) / $price) * 100, 1) : null;
    }
}
