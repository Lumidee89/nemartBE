<?php

namespace App\Http\Controllers\Storefront;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureIdempotency;
use App\Http\Resources\AddressResource;
use App\Services\Cart\CartService;
use App\Services\Orders\CheckoutService;
use App\Services\Payments\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $carts,
        private readonly CheckoutService $checkout,
        private readonly PaymentService $payments,
    ) {}

    public function show(Request $request): Response|RedirectResponse
    {
        $summary = $this->carts->summary($this->carts->forUser($request->user()));

        if ($summary['items'] === []) {
            return redirect()->route('cart.show')->with('error', 'Your cart is empty.');
        }

        $code = $request->string('code')->trim()->toString() ?: null;
        $promoError = null;
        try {
            $quote = $this->checkout->quoteWithCode($request->user(), $summary['subtotal'], $code);
        } catch (BusinessRuleException $e) {
            $quote = [...$this->checkout->quote($summary['subtotal']), 'promotion' => null];
            $promoError = $e->getMessage();
        }

        return Inertia::render('storefront/checkout', [
            'cart' => $summary,
            'quote' => $quote,
            'promoCode' => $code,
            'promoError' => $promoError,
            'addresses' => AddressResource::collection($request->user()->addresses()->orderByDesc('is_default')->get()),
            'reservationMinutes' => config('nemart.reservation_minutes'),
            'gateway' => config('payments.default'),
        ]);
    }

    public function store(Request $request): SymfonyResponse
    {
        $data = $request->validate([
            'address_id' => ['nullable', 'uuid'],
            'address' => ['required_without:address_id', 'array'],
            'address.label' => ['nullable', 'string', 'max:50'],
            'address.recipient_name' => ['required_with:address', 'string', 'max:255'],
            'address.phone' => ['required_with:address', 'string', 'max:32'],
            'address.line1' => ['required_with:address', 'string', 'max:255'],
            'address.line2' => ['nullable', 'string', 'max:255'],
            'address.city' => ['required_with:address', 'string', 'max:100'],
            'address.state' => ['required_with:address', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'promo_code' => ['nullable', 'string', 'max:40'],
        ]);

        $user = $request->user();
        $address = isset($data['address_id'])
            ? $user->addresses()->findOrFail($data['address_id'])
            : $user->addresses()->create([...$data['address'], 'is_default' => ! $user->addresses()->exists()]);

        $order = $this->checkout->placeOrder($user, $address, $data['notes'] ?? null, $data['promo_code'] ?? null);
        // The order now exists: a retry with the same key must replay this response, never re-run checkout.
        $request->attributes->set(EnsureIdempotency::COMMITTED, true);

        try {
            $payment = $this->payments->initiate($order, route('checkout.callback'));
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('orders.show', $order)
                ->with('error', "Order {$order->reference} is reserved for you, but we couldn't open the payment page. Please tap “Pay now” to try again.");
        }

        // Full-page redirect to the gateway's hosted checkout.
        return Inertia::location($payment->authorization_url);
    }
}
