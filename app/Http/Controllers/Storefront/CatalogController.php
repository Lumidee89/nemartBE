<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\AvailabilityStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Services\Catalogue\ProductQuery;
use App\Services\Reviews\ReviewService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CatalogController extends Controller
{
    public function __construct(private readonly ProductQuery $products) {}

    public function index(Request $request, ?Category $category = null): Response
    {
        $filters = $request->only(['q', 'brand', 'availability', 'min_price', 'max_price', 'sort']);
        $filters['category'] = $category?->slug ?? $request->string('category')->toString() ?: null;

        $category?->load(['parent', 'children' => fn ($q) => $q->active()]);

        return Inertia::render('storefront/catalog', [
            'products' => ProductResource::collection($this->products->paginate($filters, 12)),
            'filters' => $filters,
            'category' => $category ? [
                'name' => $category->name, 'slug' => $category->slug, 'description' => $category->description,
                'regulatory_class' => $category->regulatory_class->value,
                'parent' => $category->parent?->only(['name', 'slug']),
                'children' => $category->children->map->only(['name', 'slug']),
            ] : null,
            'brands' => Brand::query()->where('is_active', true)->orderBy('name')->get(['name', 'slug']),
            'availabilityOptions' => collect(AvailabilityStatus::cases())->filter->isSellable()->map(fn ($s) => ['value' => $s->value, 'label' => $s->label()])->values(),
            'sortOptions' => collect(ProductQuery::SORTS)->map(fn ($label, $value) => compact('value', 'label'))->values(),
        ]);
    }

    public function show(string $slug): Response
    {
        $product = Product::query()->visible()->where('slug', $slug)
            ->with(['brand', 'category.parent', 'images', 'primaryImage', 'specifications', 'approvedReviews.user:id,name'])
            ->firstOrFail();

        $related = Product::query()->visible()->where('category_id', $product->category_id)->whereKeyNot($product->id)
            ->with(['brand', 'category', 'primaryImage'])->limit(4)->get();

        return Inertia::render('storefront/product', [
            'product' => new ProductResource($product),
            'breadcrumbs' => array_values(array_filter([
                $product->category->parent?->only(['name', 'slug']),
                $product->category->only(['name', 'slug']),
            ])),
            'reviews' => $product->approvedReviews->take(10)->map(fn ($r) => [
                'id' => $r->id, 'rating' => $r->rating, 'title' => $r->title, 'body' => $r->body,
                'author' => $r->user->name, 'date' => $r->created_at->toDateString(),
            ]),
            'related' => ProductResource::collection($related),
            'canReview' => request()->user() ? app(ReviewService::class)->canReview(request()->user(), $product) : false,
        ]);
    }

    public function compare(Request $request): Response
    {
        $ids = array_slice(array_filter((array) $request->input('ids', []), 'is_string'), 0, 4);

        $products = Product::query()->visible()->whereIn('id', $ids)
            ->with(['brand', 'category', 'primaryImage', 'specifications'])->get();

        return Inertia::render('storefront/compare', [
            'products' => ProductResource::collection($products),
        ]);
    }
}
