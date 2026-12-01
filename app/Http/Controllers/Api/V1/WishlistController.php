<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class WishlistController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $ids = $request->user()->wishlist()->pluck('product_id');

        return ProductResource::collection(
            Product::query()->visible()->whereIn('id', $ids)->with(['brand', 'category', 'primaryImage'])->get()
        );
    }

    /** POST /api/v1/wishlist/{product} toggles membership. */
    public function toggle(Request $request, Product $product): JsonResponse
    {
        $existing = $request->user()->wishlist()->where('product_id', $product->id)->first();
        $existing ? $existing->delete() : $request->user()->wishlist()->create(['product_id' => $product->id]);

        return response()->json(['product_id' => $product->id, 'wishlisted' => ! $existing]);
    }
}
