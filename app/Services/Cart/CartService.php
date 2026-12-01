<?php

namespace App\Services\Cart;

use App\Exceptions\BusinessRuleException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Cart & Checkout module — cart half. All pricing and eligibility are
 * computed server-side from the current product record (PRD §6.3).
 */
class CartService
{
    public function forUser(User $user): Cart
    {
        return Cart::query()->firstOrCreate(['user_id' => $user->getKey()]);
    }

    public function forSession(string $sessionId): Cart
    {
        return Cart::query()->firstOrCreate(['session_id' => $sessionId]);
    }

    /** Resolve the current cart: user cart when signed in, otherwise session cart. */
    public function current(?User $user, ?string $sessionId): Cart
    {
        return $user ? $this->forUser($user) : $this->forSession((string) $sessionId);
    }

    /** Merge a guest session cart into the user's cart after sign-in. */
    public function mergeSessionIntoUser(string $sessionId, User $user): void
    {
        $guest = Cart::query()->where('session_id', $sessionId)->with('items')->first();

        if (! $guest) {
            return;
        }

        $cart = $this->forUser($user);

        DB::transaction(function () use ($guest, $cart) {
            foreach ($guest->items as $item) {
                $existing = $cart->items()->where('product_id', $item->product_id)->first();
                $existing
                    ? $existing->update(['quantity' => min($existing->quantity + $item->quantity, config('nemart.max_cart_item_quantity'))])
                    : $cart->items()->create(['product_id' => $item->product_id, 'quantity' => $item->quantity]);
            }
            $guest->delete();
        });
    }

    public function add(Cart $cart, Product $product, int $quantity = 1): CartItem
    {
        $existing = $cart->items()->where('product_id', $product->getKey())->first();
        $target = ($existing?->quantity ?? 0) + $quantity;

        $this->assertPurchasable($product, $target);

        return $existing
            ? tap($existing)->update(['quantity' => $target])
            : $cart->items()->create(['product_id' => $product->getKey(), 'quantity' => $target]);
    }

    public function update(CartItem $item, int $quantity): CartItem
    {
        $this->assertPurchasable($item->product, $quantity);
        $item->update(['quantity' => $quantity]);

        return $item;
    }

    public function remove(CartItem $item): void
    {
        $item->delete();
    }

    /**
     * Server-computed cart summary. Each line carries its own eligibility so
     * clients can display problems without re-implementing rules.
     *
     * @return array{id: string, items: list<array<string, mixed>>, item_count: int, subtotal: string, currency: string, can_checkout: bool}
     */
    public function summary(Cart $cart): array
    {
        $cart->load(['items.product' => fn ($q) => $q->withTrashed()->with(['primaryImage', 'brand:id,name', 'category:id,name,slug'])]);

        $subtotalKobo = 0;
        $lines = [];
        $canCheckout = $cart->items->isNotEmpty();

        foreach ($cart->items as $item) {
            $product = $item->product;
            $blockers = $product->purchaseBlockers($item->quantity);
            $unitKobo = $this->toMinor($product->price);
            $lineKobo = $unitKobo * $item->quantity;

            if ($blockers === []) {
                $subtotalKobo += $lineKobo;
            } else {
                $canCheckout = false;
            }

            $lines[] = [
                'id' => $item->id,
                'quantity' => $item->quantity,
                'unit_price' => $this->fromMinor($unitKobo),
                'line_total' => $this->fromMinor($lineKobo),
                'is_available' => $blockers === [],
                'issues' => $blockers,
                'product' => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'sku' => $product->sku,
                    'brand' => $product->brand?->name,
                    'category' => $product->category?->only(['name', 'slug']),
                    'image' => $product->primaryImage?->url,
                    'availability' => $product->availability->value,
                    'lead_time_days' => $product->lead_time_days,
                    'max_quantity' => $product->availability->isStockBound() ? $product->availableQuantity() : config('nemart.max_cart_item_quantity'),
                ],
            ];
        }

        return [
            'id' => $cart->id,
            'items' => $lines,
            'item_count' => (int) $cart->items->sum('quantity'),
            'subtotal' => $this->fromMinor($subtotalKobo),
            'currency' => config('nemart.currency'),
            'can_checkout' => $canCheckout,
        ];
    }

    private function assertPurchasable(Product $product, int $quantity): void
    {
        if ($quantity < 1 || $quantity > config('nemart.max_cart_item_quantity')) {
            throw new BusinessRuleException('Invalid quantity.');
        }

        $blockers = $product->purchaseBlockers($quantity);

        if ($blockers !== []) {
            throw new BusinessRuleException($blockers[0]);
        }
    }

    /** Integer minor units (kobo) — never float arithmetic on money. */
    private function toMinor(string|int|float $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', (string) $amount, 2), 2, '0');

        return ((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');
    }

    private function fromMinor(int $minor): string
    {
        return intdiv($minor, 100).'.'.str_pad((string) ($minor % 100), 2, '0', STR_PAD_LEFT);
    }
}
