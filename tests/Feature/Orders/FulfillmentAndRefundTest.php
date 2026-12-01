<?php

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Cart\CartService;
use App\Services\Orders\CheckoutService;
use App\Services\Payments\PaymentService;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FulfillmentAndRefundTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessControlSeeder::class);
        config(['payments.default' => 'fake', 'nemart.delivery.flat_fee' => '0.00']);
        $this->customer = User::factory()->create();
    }

    private function paidOrder(int $stock = 10, int $qty = 2, string $price = '1000.00'): Order
    {
        $product = Product::factory()->withStock($stock)->create(['price' => $price]);
        $address = $this->customer->addresses()->create(['recipient_name' => 'Ada', 'phone' => '0800', 'line1' => '1 Road', 'city' => 'Ikeja', 'state' => 'Lagos']);
        app(CartService::class)->add(app(CartService::class)->forUser($this->customer), $product, $qty);
        $order = app(CheckoutService::class)->placeOrder($this->customer, $address);

        $payment = app(PaymentService::class)->initiate($order, 'http://localhost/cb');
        $payment->forceFill(['gateway_response' => ['fake_outcome' => 'success']])->save();
        app(PaymentService::class)->verify($payment);

        return $order->fresh();
    }

    public function test_fulfillment_progress_rolls_up_to_order_delivery(): void
    {
        $order = $this->paidOrder();
        $this->assertSame(OrderStatus::PROCESSING, $order->status);
        $staff = User::factory()->staff('order_manager')->create();
        $f = $order->fulfillments->first();

        $this->actingAs($staff)->patch(route('admin.fulfillments.update', $f), ['status' => 'READY_FOR_DISPATCH'])->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::READY_FOR_DISPATCH, $order->fresh()->status);

        $this->actingAs($staff)->patch(route('admin.fulfillments.update', $f), ['status' => 'SHIPPED'])->assertSessionHas('error');
        $this->actingAs($staff)->patch(route('admin.fulfillments.update', $f), ['status' => 'SHIPPED', 'carrier' => 'GIG Logistics', 'tracking_number' => 'GIG123']);
        $this->assertSame(OrderStatus::SHIPPED, $order->fresh()->status);

        $this->actingAs($staff)->patch(route('admin.fulfillments.update', $f), ['status' => 'DELIVERED']);
        $this->assertSame(OrderStatus::DELIVERED, $order->fresh()->status);
        $this->assertNotNull($order->fresh()->delivered_at);

        // Customer sees independent states
        $this->actingAs($this->customer)->get(route('orders.show', $order))->assertOk();
    }

    public function test_invalid_fulfillment_transition_rejected(): void
    {
        $order = $this->paidOrder();
        $staff = User::factory()->staff('order_manager')->create();

        $this->actingAs($staff)->patch(route('admin.fulfillments.update', $order->fulfillments->first()), ['status' => 'DELIVERED'])->assertSessionHas('error');
        $this->assertSame(OrderStatus::PROCESSING, $order->fresh()->status);
    }

    public function test_partial_then_full_refund(): void
    {
        $order = $this->paidOrder(qty: 2, price: '1000.00');
        $finance = User::factory()->staff('finance_manager')->create();

        $this->actingAs($finance)->post(route('admin.orders.refund', $order), ['amount' => '500.00', 'reason' => 'Damaged packaging'])->assertSessionHasNoErrors();
        $this->assertSame(PaymentStatus::PARTIALLY_REFUNDED, $order->fresh()->payment_status);

        $this->actingAs($finance)->post(route('admin.orders.refund', $order), ['amount' => '1600.00', 'reason' => 'Too much'])->assertSessionHas('error');

        $this->actingAs($finance)->post(route('admin.orders.refund', $order), ['amount' => '1500.00', 'reason' => 'Customer returned item']);
        $order->refresh();
        $this->assertSame(PaymentStatus::REFUNDED, $order->payment_status);
        $this->assertSame(OrderStatus::REFUNDED, $order->status);
        $this->assertSame('2000.00', $order->refunded_total);
    }

    public function test_only_finance_can_refund(): void
    {
        $order = $this->paidOrder();
        $orders = User::factory()->staff('order_manager')->create();

        $this->actingAs($orders)->post(route('admin.orders.refund', $order), ['amount' => '100.00', 'reason' => 'Trying it'])->assertForbidden();
        $this->assertDatabaseCount('refunds', 0);
    }

    public function test_customer_cancel_releases_reservation(): void
    {
        $product = Product::factory()->withStock(3)->create();
        $address = $this->customer->addresses()->create(['recipient_name' => 'Ada', 'phone' => '0800', 'line1' => '1 Road', 'city' => 'Ikeja', 'state' => 'Lagos']);
        app(CartService::class)->add(app(CartService::class)->forUser($this->customer), $product, 3);
        $order = app(CheckoutService::class)->placeOrder($this->customer, $address);

        $this->actingAs($this->customer)->post(route('orders.cancel', $order))->assertSessionHas('success');

        $this->assertSame(OrderStatus::CANCELLED, $order->fresh()->status);
        $this->assertSame(0, $product->fresh()->reserved_quantity);
        $this->assertTrue($product->fresh()->isPurchasable(3));
    }

    public function test_staff_cancel_after_payment_restocks(): void
    {
        $order = $this->paidOrder(stock: 10, qty: 4);
        $product = $order->items->first()->product;
        $this->assertSame(6, $product->fresh()->stock_quantity);

        $staff = User::factory()->staff('order_manager')->create();
        $this->actingAs($staff)->post(route('admin.orders.cancel', $order), ['reason' => 'Customer request by phone']);

        $this->assertSame(OrderStatus::CANCELLED, $order->fresh()->status);
        $this->assertSame(10, $product->fresh()->stock_quantity);
    }

    public function test_customers_cannot_see_others_orders(): void
    {
        $order = $this->paidOrder();
        $this->actingAs(User::factory()->create())->get(route('orders.show', $order))->assertNotFound();
    }

    public function test_admin_order_pages_render(): void
    {
        $order = $this->paidOrder();
        $admin = User::factory()->staff('super_admin')->create();

        $this->actingAs($admin)->get(route('admin.orders.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.orders.show', $order))->assertOk();
        $this->actingAs($admin)->get(route('admin.payments.index'))->assertOk();
    }
}
