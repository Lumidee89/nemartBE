<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\Product;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        $base = fn () => Product::query()->visible()->with(['brand', 'category', 'primaryImage']);

        $drones = Category::query()->where('slug', 'drones')->first();

        return Inertia::render('storefront/home', [
            'featured' => ProductResource::collection($base()->where('is_featured', true)->orderByDesc('rating_average')->limit(8)->get()),
            'drones' => ProductResource::collection($drones ? $base()->whereIn('category_id', $drones->selfAndChildIds())->orderByDesc('is_featured')->orderBy('price')->limit(4)->get() : collect()),
            'newArrivals' => ProductResource::collection($base()->latest('published_at')->limit(4)->get()),
            'categories' => Category::query()->roots()->active()->orderBy('sort_order')
                ->get(['id', 'name', 'slug', 'icon', 'description', 'regulatory_class'])
                ->map(fn (Category $c) => [
                    ...$c->only(['id', 'name', 'slug', 'icon', 'description']),
                    'regulatory_class' => $c->regulatory_class->value,
                    // Count includes subcategories — products are filed under leaf categories.
                    'products_count' => Product::query()->visible()->whereIn('category_id', $c->selfAndChildIds())->count(),
                ]),
        ]);
    }
}
