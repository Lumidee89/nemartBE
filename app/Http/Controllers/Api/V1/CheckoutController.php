<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureIdempotency;
use App\Http\Resources\OrderResource;
use App\Services\Cart\CartService;
use App\Services\Orders\CheckoutService;
use App\Services\Payments\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $carts,
        private readonly CheckoutService $checkout,
        private readonly PaymentService $payments,
    ) {}

    /** GET /api/v1/checkout/quote — server-computed totals incl. delivery. */
    public function quote(Request $request): JsonResponse
    {
        $summary = $this->carts->summary($this->carts->forUser($request->user()));

        return response()->json([
            ...$this->checkout->quoteWithCode($request->user(), $summary['subtotal'], $request->string('code')->trim()->toString() ?: null),
            'currency' => $summary['currency'],
            'can_checkout' => $summary['can_checkout'],
            'reservation_minutes' => config('nemart.reservation_minutes'),
        ]);
    }

    /** POST /api/v1/checkout {address_id, notes} → order + hosted payment URL */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'address_id' => ['required', 'uuid'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'promo_code' => ['nullable', 'string', 'max:40'],
        ]);

        $user = $request->user();
        $address = $user->addresses()->findOrFail($data['address_id']);
        $order = $this->checkout->placeOrder($user, $address, $data['notes'] ?? null, $data['promo_code'] ?? null);
        // The order now exists: a retry with the same key must replay this response, never re-run checkout.
        $request->attributes->set(EnsureIdempotency::COMMITTED, true);

        try {
            $payment = $this->payments->initiate($order, route('checkout.app-callback'));
        } catch (\Throwable $e) {
            report($e);

            // Order placed, payment page unavailable: the app opens the order, where "Pay now" retries.
            return response()->json([
                'order' => new OrderResource($order->load('items')),
                'payment' => null,
                'payment_error' => 'Your order is reserved, but we couldn\'t open the payment page. Please tap “Pay now” to try again.',
            ], 201);
        }

        return response()->json([
            'order' => new OrderResource($order->load('items')),
            'payment' => ['reference' => $payment->reference, 'authorization_url' => $payment->authorization_url, 'provider' => $payment->provider],
        ], 201);
    }
}
