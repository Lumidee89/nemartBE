<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Customer-facing product shape. Never exposes cost price, supplier or margin.
 *
 * @mixin Product
 */
class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $blockers = $this->purchaseBlockers();

        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'name' => $this->name,
            'slug' => $this->slug,
            'model' => $this->model,
            'short_description' => $this->short_description,
            'description' => $this->when($this->relationLoaded('specifications'), $this->description),
            'price' => $this->price,
            'compare_at_price' => $this->compare_at_price,
            'currency' => $this->currency,
            'availability' => $this->availability->value,
            'availability_label' => $this->availability->label(),
            'stock_available' => $this->availability->isStockBound() ? $this->availableQuantity() : null,
            'lead_time_days' => $this->lead_time_days,
            'source' => $this->source->value,
            'warranty_months' => $this->warranty_months,
            'warranty_terms' => $this->when($this->relationLoaded('specifications'), $this->warranty_terms),
            'regulatory_class' => $this->regulatory_class->value,
            'is_featured' => $this->is_featured,
            'badge' => $this->badge,
            'rating' => ['average' => (float) $this->rating_average, 'count' => $this->rating_count],
            'is_purchasable' => $blockers === [],
            'purchase_blockers' => $blockers,
            'image' => $this->whenLoaded('primaryImage', fn () => $this->primaryImage?->url),
            'images' => $this->whenLoaded('images', fn () => $this->images->map(fn ($i) => ['url' => $i->url, 'alt' => $i->alt, 'type' => $i->type])),
            'brand' => new BrandResource($this->whenLoaded('brand')),
            'category' => new CategoryResource($this->whenLoaded('category')),
            'specifications' => $this->whenLoaded('specifications', fn () => $this->specifications->map(fn ($s) => [
                'group' => $s->group, 'name' => $s->name, 'value' => $s->value, 'unit' => $s->unit,
            ])),
        ];
    }
}
