<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Product;
use App\Services\Cart\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private readonly CartService $carts) {}

    public function show(Request $request): JsonResponse
    {
        return response()->json($this->carts->summary($this->carts->forUser($request->user())));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'uuid'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:'.config('nemart.max_cart_item_quantity')],
        ]);

        $product = Product::query()->findOrFail($data['product_id']);
        $cart = $this->carts->forUser($request->user());
        $this->carts->add($cart, $product, (int) ($data['quantity'] ?? 1));

        return response()->json($this->carts->summary($cart), 201);
    }

    public function update(Request $request, CartItem $item): JsonResponse
    {
        $this->authorizeItem($request, $item);
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:'.config('nemart.max_cart_item_quantity')]]);

        $this->carts->update($item, (int) $data['quantity']);

        return response()->json($this->carts->summary($item->cart));
    }

    public function destroy(Request $request, CartItem $item): JsonResponse
    {
        $this->authorizeItem($request, $item);
        $cart = $item->cart;
        $this->carts->remove($item);

        return response()->json($this->carts->summary($cart));
    }

    private function authorizeItem(Request $request, CartItem $item): void
    {
        abort_unless($item->cart->user_id === $request->user()->id, 404);
    }
}
