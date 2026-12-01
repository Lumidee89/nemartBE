<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\Catalogue\ProductQuery;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    public function __construct(private readonly ProductQuery $products) {}

    /**
     * GET /api/v1/products?q=&category=&brand[]=&availability[]=&min_price=&max_price=&sort=&per_page=
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', 'string', 'max:120'],
            'brand' => ['nullable'],
            'availability' => ['nullable'],
            'source' => ['nullable', 'string'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'featured' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'in:'.implode(',', array_keys(ProductQuery::SORTS))],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:60'],
        ]);

        return ProductResource::collection($this->products->paginate($filters, (int) ($filters['per_page'] ?? 12)));
    }

    public function show(string $slug): ProductResource
    {
        $product = Product::query()->visible()
            ->where('slug', $slug)
            ->with(['brand', 'category', 'images', 'primaryImage', 'specifications'])
            ->firstOrFail();

        return new ProductResource($product);
    }

    /** GET /api/v1/products/compare?ids[]=... (max 4) */
    public function compare(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate(['ids' => ['required', 'array', 'min:1', 'max:4'], 'ids.*' => ['uuid']]);

        $products = Product::query()->visible()->whereIn('id', $data['ids'])
            ->with(['brand', 'category', 'primaryImage', 'images', 'specifications'])
            ->get();

        return ProductResource::collection($products);
    }
}
