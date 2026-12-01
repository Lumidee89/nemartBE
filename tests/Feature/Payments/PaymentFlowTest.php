<?php

namespace Tests\Feature\Payments;

use App\Enums\AvailabilityStatus;
use App\Enums\FulfillmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Address;
use App\Models\Order;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Cart\CartService;
use App\Services\Orders\CheckoutService;
use App\Services\Payments\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Address $address;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'payments.default' => 'paystack',
            'payments.paystack.secret_key' => 'sk_test_secret',
            'nemart.delivery.flat_fee' => '0.00',
        ]);
        $this->user = User::factory()->create();
        $this->address = $this->user->addresses()->create(['recipient_name' => 'Ada', 'phone' => '0800', 'line1' => '1 Road', 'city' => 'Ikeja', 'state' => 'Lagos']);
    }

    private function placeOrder(array $lines): Order
    {
        $cart = app(CartService::class)->forUser($this->user);
        foreach ($lines as [$product, $qty]) {
            app(CartService::class)->add($cart, $product, $qty);
        }

        return app(CheckoutService::class)->placeOrder($this->user, $this->address);
    }

    private function fakePaystack(string $status, ?int $amountKobo = null): void
    {
        Http::fake([
            'api.paystack.co/transaction/initialize' => Http::response(['status' => true, 'data' => ['authorization_url' => 'https://checkout.paystack.com/abc', 'reference' => 'x']]),
            'api.paystack.co/transaction/verify/*' => function ($request) use ($status, $amountKobo) {
                $order = Order::query()->latest()->first();

                return Http::response(['status' => true, 'data' => [
                    'status' => $status, 'id' => 991, 'channel' => 'card', 'currency' => 'NGN',
                    'amount' => $amountKobo ?? (int) round($order->total * 100), 'gateway_response' => 'Declined',
                ]]);
            },
            'api.paystack.co/refund' => Http::response(['status' => true, 'data' => ['id' => 555]]),
        ]);
    }

    public function test_successful_payment_confirms_order_consumes_stock_and_splits_fulfillment(): void
    {
        $owned = Product::factory()->withStock(10)->create(['price' => '1000.00']);
        $supplier = Supplier::factory()->create();
        $sourced = Product::factory()->withStock(0)->availability(AvailabilityStatus::AVAILABLE_ON_ORDER)
            ->create(['price' => '2000.00', 'source' => 'THIRD_PARTY_SOURCED', 'supplier_id' => $supplier->id, 'lead_time_days' => 10]);

        $order = $this->placeOrder([[$owned, 2], [$sourced, 1]]);
        $this->fakePaystack('success');

        $payment = app(PaymentService::class)->initiate($order, 'http://localhost/checkout/callback');
        $this->assertSame('https://checkout.paystack.com/abc', $payment->authorization_url);

        app(PaymentService::class)->verify($payment);

        $order->refresh();
        $this->assertSame(PaymentStatus::SUCCESS, $order->payment_status);
        $this->assertSame(OrderStatus::PROCUREMENT_PENDING, $order->status);
        $this->assertSame(8, $owned->fresh()->stock_quantity);
        $this->assertSame(0, $owned->fresh()->reserved_quantity);

        // PRD §13.9 — items from different sources → separate fulfillment tasks.
        $this->assertSame(2, $order->fulfillments()->count());
        $this->assertSame(
            [FulfillmentStatus::PENDING->value, FulfillmentStatus::PROCUREMENT_PENDING->value],
            $order->fulfillments->sortBy('reference')->map(fn ($f) => $f->status->value)->values()->all(),
        );
        $this->assertDatabaseHas('order_status_histories', ['order_id' => $order->id, 'to_status' => 'PAYMENT_CONFIRMED', 'source' => 'gateway']);
    }

    public function test_underpayment_is_rejected(): void
    {
        $order = $this->placeOrder([[Product::factory()->withStock(5)->create(['price' => '1000.00']), 1]]);
        $this->fakePaystack('success', amountKobo: 100);
        $payment = app(PaymentService::class)->initiate($order, 'http://localhost/cb');

        app(PaymentService::class)->verify($payment);

        $this->assertSame(PaymentStatus::FAILED, $payment->fresh()->status);
        $this->assertSame(OrderStatus::PENDING_PAYMENT, $order->fresh()->status);
    }

    public function test_failed_payment_leaves_order_payable(): void
    {
        $order = $this->placeOrder([[Product::factory()->withStock(5)->create(), 1]]);
        $this->fakePaystack('failed');
        $payment = app(PaymentService::class)->initiate($order, 'http://localhost/cb');

        app(PaymentService::class)->verify($payment);

        $this->assertSame(PaymentStatus::FAILED, $payment->fresh()->status);
        $this->assertTrue($order->fresh()->canBePaid());
    }

    public function test_webhook_requires_valid_signature(): void
    {
        $this->postJson('/api/v1/webhooks/paystack', ['event' => 'charge.success', 'data' => ['reference' => 'x']], ['x-paystack-signature' => 'bogus'])
            ->assertUnauthorized();
    }

    public function test_duplicate_webhooks_do_not_duplicate_effects(): void
    {
        $product = Product::factory()->withStock(5)->create(['price' => '1000.00']);
        $order = $this->placeOrder([[$product, 2]]);
        $this->fakePaystack('success');
        $payment = app(PaymentService::class)->initiate($order, 'http://localhost/cb');

        $body = json_encode(['event' => 'charge.success', 'data' => ['id' => 991, 'reference' => $payment->reference]]);
        $headers = ['x-paystack-signature' => hash_hmac('sha512', $body, 'sk_test_secret'), 'CONTENT_TYPE' => 'application/json'];

        $this->call('POST', '/api/v1/webhooks/paystack', [], [], [], $this->transformHeadersToServerVars($headers), $body)->assertOk()->assertJsonPath('message', 'OK');
        $this->call('POST', '/api/v1/webhooks/paystack', [], [], [], $this->transformHeadersToServerVars($headers), $body)->assertOk()->assertJsonPath('message', 'Duplicate event');

        // Callback redirect racing the webhook must also be a no-op.
        app(PaymentService::class)->verify($payment->fresh());

        $this->assertSame(3, $product->fresh()->stock_quantity, 'stock deducted exactly once');
        $this->assertSame(1, $order->fulfillments()->count());
        $this->assertDatabaseCount('payment_events', 1);
        $this->assertSame(1, $order->history()->where('to_status', 'PAYMENT_CONFIRMED')->count());
    }

    public function test_expired_unpaid_orders_release_stock_unless_paid(): void
    {
        $product = Product::factory()->withStock(5)->create();
        $unpaid = $this->placeOrder([[$product, 2]]);
        $this->fakePaystack('abandoned');
        app(PaymentService::class)->initiate($unpaid, 'http://localhost/cb');

        $this->travel(config('nemart.reservation_minutes') + 1)->minutes();
        Artisan::call('nemart:expire-unpaid-orders');

        $this->assertSame(OrderStatus::CANCELLED, $unpaid->fresh()->status);
        $this->assertSame(0, $product->fresh()->reserved_quantity);
        $this->assertSame(5, $product->fresh()->stock_quantity);
    }

    public function test_expiry_job_confirms_a_last_second_payment_instead_of_cancelling(): void
    {
        $product = Product::factory()->withStock(5)->create();
        $order = $this->placeOrder([[$product, 1]]);
        $this->fakePaystack('success');
        app(PaymentService::class)->initiate($order, 'http://localhost/cb');

        $this->travel(config('nemart.reservation_minutes') + 1)->minutes();
        Artisan::call('nemart:expire-unpaid-orders');

        $this->assertSame(PaymentStatus::SUCCESS, $order->fresh()->payment_status);
        $this->assertNotSame(OrderStatus::CANCELLED, $order->fresh()->status);
    }

    public function test_payment_callback_verifies_and_redirects_owner(): void
    {
        $order = $this->placeOrder([[Product::factory()->withStock(5)->create(), 1]]);
        $this->fakePaystack('success');
        $payment = app(PaymentService::class)->initiate($order, route('checkout.callback'));

        $this->actingAs($this->user)
            ->get(route('checkout.callback', ['reference' => $payment->reference, 'trxref' => $payment->reference]))
            ->assertRedirect(route('orders.show', $order));

        $this->assertSame(PaymentStatus::SUCCESS, $payment->fresh()->status);
    }

    public function test_app_callback_verifies_and_hands_back_to_the_mobile_app(): void
    {
        $order = $this->placeOrder([[Product::factory()->withStock(5)->create(), 1]]);
        $this->fakePaystack('success');
        $payment = app(PaymentService::class)->initiate($order, route('checkout.app-callback'));

        $expected = 'nemart://payment?'.http_build_query(['reference' => $payment->reference, 'status' => 'SUCCESS', 'order' => $order->id]);

        // Signed-out in-app browser session, as the mobile app opens it.
        $this->get(route('checkout.app-callback', ['trxref' => $payment->reference, 'reference' => $payment->reference]))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('href="'.e($expected).'"', false)
            ->assertSee('window.location.replace(', false)
            ->assertSee('Payment received');

        $this->assertSame(PaymentStatus::SUCCESS, $payment->fresh()->status);
    }

    public function test_api_checkout_uses_the_app_return_url(): void
    {
        $order = $this->placeOrder([[Product::factory()->withStock(5)->create(), 1]]);
        Http::fake(['api.paystack.co/transaction/initialize' => Http::response(['status' => true, 'data' => ['authorization_url' => 'https://checkout.paystack.com/x', 'access_code' => 'x']])]);

        $this->actingAs($this->user, 'sanctum')->postJson("/api/v1/orders/{$order->id}/pay")->assertOk();

        Http::assertSent(fn ($request) => str_contains($request->url(), 'initialize') && $request['callback_url'] === route('checkout.app-callback'));
    }
}
