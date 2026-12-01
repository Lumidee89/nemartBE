<?php

namespace App\Services\Catalogue;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Shared catalogue search / filter / sort used by both the Inertia storefront
 * and the /api/v1 endpoints, so web and mobile behave identically.
 */
class ProductQuery
{
    public const SORTS = [
        'featured' => 'Featured',
        'newest' => 'Newest',
        'price_asc' => 'Price: Low to High',
        'price_desc' => 'Price: High to Low',
        'rating' => 'Top Rated',
        'name' => 'Name A–Z',
    ];

    /**
     * @param array{q?: ?string, category?: ?string, brand?: string|array|null, availability?: string|array|null,
     *              min_price?: mixed, max_price?: mixed, source?: ?string, sort?: ?string, featured?: mixed} $filters
     */
    public function build(array $filters): Builder
    {
        $query = Product::query()
            ->visible()
            ->with(['brand', 'category', 'primaryImage']);

        if ($term = trim((string) ($filters['q'] ?? ''))) {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
            $query->where(function (Builder $q) use ($like) {
                $q->where('name', 'like', $like)
                    ->orWhere('model', 'like', $like)
                    ->orWhere('sku', 'like', $like)
                    ->orWhere('short_description', 'like', $like)
                    ->orWhereHas('brand', fn (Builder $b) => $b->where('name', 'like', $like))
                    ->orWhereHas('specifications', fn (Builder $s) => $s->where('value', 'like', $like));
            });
        }

        if ($slug = $filters['category'] ?? null) {
            $category = Category::query()->where('slug', $slug)->first();
            $query->whereIn('category_id', $category ? $category->selfAndChildIds() : []);
        }

        if ($brands = array_filter((array) ($filters['brand'] ?? []))) {
            $query->whereHas('brand', fn (Builder $b) => $b->whereIn('slug', $brands));
        }

        if ($availability = array_filter((array) ($filters['availability'] ?? []))) {
            $query->whereIn('availability', $availability);
        }

        if (($source = $filters['source'] ?? null) !== null && $source !== '') {
            $query->where('source', $source);
        }

        if (is_numeric($filters['min_price'] ?? null)) {
            $query->where('price', '>=', $filters['min_price']);
        }

        if (is_numeric($filters['max_price'] ?? null)) {
            $query->where('price', '<=', $filters['max_price']);
        }

        if (filter_var($filters['featured'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $query->where('is_featured', true);
        }

        return match ($filters['sort'] ?? 'featured') {
            'newest' => $query->latest('published_at'),
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'rating' => $query->orderByDesc('rating_average')->orderByDesc('rating_count'),
            'name' => $query->orderBy('name'),
            default => $query->orderByDesc('is_featured')->latest('published_at'),
        };
    }

    public function paginate(array $filters, int $perPage = 12): LengthAwarePaginator
    {
        return $this->build($filters)->paginate(min(max($perPage, 1), 60))->withQueryString();
    }
}
