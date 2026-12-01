<?php

namespace Tests\Feature\Payments;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Cart\CartService;
use App\Services\Orders\CheckoutService;
use App\Services\Payments\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Regression: Paystack's "abandoned" (not yet paid) must not be treated as final. */
class PaystackAbandonedTest extends TestCase
{
    use RefreshDatabase;

    public function test_abandoned_then_paid_is_still_confirmed(): void
    {
        config(['payments.default' => 'paystack', 'payments.paystack.secret_key' => 'sk_test_x', 'nemart.delivery.flat_fee' => '0.00']);
        $user = User::factory()->create();
        $address = $user->addresses()->create(['recipient_name' => 'A', 'phone' => '1', 'line1' => 'x', 'city' => 'x', 'state' => 'x']);
        app(CartService::class)->add(app(CartService::class)->forUser($user), Product::factory()->withStock(3)->create(['price' => '1000.00']), 1);
        $order = app(CheckoutService::class)->placeOrder($user, $address);

        $state = 'abandoned';
        Http::fake([
            'api.paystack.co/transaction/initialize' => Http::response(['status' => true, 'data' => ['authorization_url' => 'https://checkout.paystack.com/x']]),
            'api.paystack.co/transaction/verify/*' => function () use (&$state) {
                return Http::response(['status' => true, 'data' => ['status' => $state, 'id' => 1, 'amount' => 100000, 'currency' => 'NGN']]);
            },
        ]);

        $payment = app(PaymentService::class)->initiate($order, 'http://localhost/cb');
        app(PaymentService::class)->verify($payment);
        $this->assertSame(PaymentStatus::PENDING, $payment->fresh()->status);

        $state = 'success';
        app(PaymentService::class)->verify($payment->fresh());

        $this->assertSame(PaymentStatus::SUCCESS, $payment->fresh()->status);
        $this->assertSame(OrderStatus::PROCESSING, Order::find($order->id)->status);
    }
}
