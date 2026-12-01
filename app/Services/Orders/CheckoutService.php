<?php

namespace App\Services\Orders;

use App\Exceptions\BusinessRuleException;
use App\Models\Address;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\OrderUpdated;
use App\Services\Audit\AuditLogger;
use App\Services\Cart\CartService;
use App\Services\Inventory\ReservationService;
use App\Services\Promotions\PromotionService;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

/**
 * Turns a cart into a PENDING_PAYMENT order. Prices, eligibility, stock and
 * totals are all recomputed here from locked product rows (PRD §6.3, §7.1).
 */
class CheckoutService
{
    public function __construct(
        private readonly CartService $carts,
        private readonly ReservationService $reservations,
        private readonly OrderStateMachine $states,
        private readonly AuditLogger $audit,
        private readonly PromotionService $promotions,
    ) {}

    /**
     * Server-side totals. The discount applies to goods only; free delivery is
     * judged on the pre-discount subtotal.
     *
     * @return array{subtotal: string, discount: string, delivery_fee: string, total: string}
     */
    public function quote(string $subtotal, int $discountMinor = 0): array
    {
        $sub = Money::toMinor($subtotal);
        $fee = $sub >= Money::toMinor(config('nemart.delivery.free_over')) || $sub === 0 ? 0 : Money::toMinor(config('nemart.delivery.flat_fee'));
        $discount = min($discountMinor, $sub);

        return [
            'subtotal' => Money::fromMinor($sub),
            'discount' => Money::fromMinor($discount),
            'delivery_fee' => Money::fromMinor($fee),
            'total' => Money::fromMinor($sub - $discount + $fee),
        ];
    }

    /** Quote including an optional promo code (throws if the code is invalid). */
    public function quoteWithCode(User $user, string $subtotal, ?string $code): array
    {
        if (! $code) {
            return [...$this->quote($subtotal), 'promotion' => null];
        }

        [$promotion, $discount] = $this->promotions->evaluate($code, $user, Money::toMinor($subtotal));

        return [...$this->quote($subtotal, $discount), 'promotion' => ['code' => $promotion->code, 'name' => $promotion->name]];
    }

    public function placeOrder(User $user, Address $address, ?string $notes = null, ?string $promoCode = null): Order
    {
        if ($address->user_id !== $user->id) {
            throw new BusinessRuleException('Invalid delivery address.');
        }

        $cart = $this->carts->forUser($user);

        return DB::transaction(function () use ($user, $address, $notes, $cart, $promoCode) {
            // Serialise checkouts of the same cart: a double-submitted "Place order"
            // waits here, then finds the cart already emptied instead of creating
            // a second order.
            Cart::query()->whereKey($cart->id)->lockForUpdate()->first();
            $items = $cart->items()->get();
            if ($items->isEmpty()) {
                throw new BusinessRuleException('Your cart is empty.');
            }

            // Lock every product in a stable order to avoid deadlocks between checkouts.
            $products = Product::query()->whereIn('id', $items->pluck('product_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $subtotal = 0;
            $lines = [];
            foreach ($items as $item) {
                $product = $products->get($item->product_id);
                if (! $product) {
                    throw new BusinessRuleException('A product in your cart is no longer available.');
                }

                $blockers = $product->purchaseBlockers($item->quantity);
                if ($blockers !== []) {
                    throw new BusinessRuleException("{$product->name}: {$blockers[0]}");
                }

                $unit = Money::toMinor($product->price);
                $subtotal += $unit * $item->quantity;
                $lines[] = [$product, $item->quantity, $unit];
            }

            $promotion = null;
            $discount = 0;
            if ($promoCode) {
                [$promotion, $discount] = $this->promotions->evaluate($promoCode, $user, $subtotal);
            }
            $totals = $this->quote(Money::fromMinor($subtotal), $discount);

            $order = Order::create([
                'user_id' => $user->id,
                'currency' => config('nemart.currency'),
                'subtotal' => $totals['subtotal'],
                'discount_total' => $totals['discount'],
                'promotion_id' => $promotion?->id,
                'promotion_code' => $promotion?->code,
                'delivery_fee' => $totals['delivery_fee'],
                'total' => $totals['total'],
                'shipping_address' => $address->only(['label', 'recipient_name', 'phone', 'line1', 'line2', 'city', 'state', 'postal_code', 'country']),
                'contact_email' => $user->email,
                'contact_phone' => $address->phone ?? $user->phone,
                'customer_notes' => $notes,
                'requires_compliance_check' => collect($lines)->contains(fn ($l) => $l[0]->regulatory_class->requiresApproval()),
                'reserved_until' => now()->addMinutes(config('nemart.reservation_minutes')),
            ]);

            foreach ($lines as [$product, $qty, $unit]) {
                $order->items()->create([
                    'product_id' => $product->id,
                    'sku' => $product->sku,
                    'name' => $product->name,
                    'source' => $product->source,
                    'supplier_id' => $product->supplier_id,
                    'regulatory_class' => $product->regulatory_class->value,
                    'unit_price' => Money::fromMinor($unit),
                    'quantity' => $qty,
                    'line_total' => Money::fromMinor($unit * $qty),
                ]);

                // Only stock-bound items are held; "available on order" items are procured after payment.
                if ($product->availability->isStockBound()) {
                    $this->reservations->hold($order, $product, $qty);
                }
            }

            if ($promotion) {
                $this->promotions->redeem($promotion, $order, $discount);
            }

            $this->states->recordCreated($order, $user);
            $cart->items()->delete();
            $user->notify(new OrderUpdated($order, 'placed'));
            $this->audit->log('order.placed', $order, new: ['reference' => $order->reference, 'total' => $order->total], actor: $user);

            return $order;
        });
    }
}
