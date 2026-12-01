<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Services\Cart\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    public function __construct(private readonly CartService $carts) {}

    public function show(Request $request): Response
    {
        return Inertia::render('storefront/cart', [
            'cart' => $this->carts->summary($this->cart($request)),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'uuid'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:'.config('nemart.max_cart_item_quantity')],
        ]);

        $product = Product::query()->findOrFail($data['product_id']);
        $this->carts->add($this->cart($request), $product, (int) ($data['quantity'] ?? 1));

        return back()->with('success', "{$product->name} added to cart.");
    }

    public function update(Request $request, CartItem $item): RedirectResponse
    {
        $this->authorizeItem($request, $item);
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:'.config('nemart.max_cart_item_quantity')]]);
        $this->carts->update($item, (int) $data['quantity']);

        return back();
    }

    public function destroy(Request $request, CartItem $item): RedirectResponse
    {
        $this->authorizeItem($request, $item);
        $this->carts->remove($item);

        return back()->with('success', 'Item removed.');
    }

    private function cart(Request $request): Cart
    {
        if ($request->user()) {
            return $this->carts->forUser($request->user());
        }

        $token = $request->session()->get('cart_token') ?? tap((string) Str::uuid(), fn ($t) => $request->session()->put('cart_token', $t));

        return $this->carts->forSession($token);
    }

    private function authorizeItem(Request $request, CartItem $item): void
    {
        abort_unless($item->cart_id === $this->cart($request)->id, 404);
    }
}
