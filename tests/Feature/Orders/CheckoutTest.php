<?php

namespace Tests\Feature\Orders;

use App\Enums\AvailabilityStatus;
use App\Enums\ComplianceStatus;
use App\Enums\OrderStatus;
use App\Models\Address;
use App\Models\Product;
use App\Models\User;
use App\Services\Cart\CartService;
use App\Services\Orders\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Address $address;

    protected function setUp(): void
    {
        parent::setUp();
        config(['payments.default' => 'fake', 'nemart.delivery.flat_fee' => '5000.00', 'nemart.delivery.free_over' => '500000.00']);
        $this->user = User::factory()->create();
        $this->address = $this->user->addresses()->create([
            'recipient_name' => 'Ada', 'phone' => '0800', 'line1' => '1 Road', 'city' => 'Ikeja', 'state' => 'Lagos', 'is_default' => true,
        ]);
    }

    private function addToCart(Product $product, int $qty): void
    {
        app(CartService::class)->add(app(CartService::class)->forUser($this->user), $product, $qty);
    }

    public function test_checkout_creates_pending_order_with_server_totals_and_reserves_stock(): void
    {
        $product = Product::factory()->withStock(10)->create(['price' => '1500.50']);
        $this->addToCart($product, 3);

        Sanctum::actingAs($this->user);
        $res = $this->postJson('/api/v1/checkout', ['address_id' => $this->address->id])->assertCreated();

        $res->assertJsonPath('order.status', 'PENDING_PAYMENT')
            ->assertJsonPath('order.subtotal', '4501.50')
            ->assertJsonPath('order.delivery_fee', '5000.00')
            ->assertJsonPath('order.total', '9501.50')
            ->assertJsonPath('payment.provider', 'fake');

        $product->refresh();
        $this->assertSame(10, $product->stock_quantity, 'stock only leaves on payment');
        $this->assertSame(3, $product->reserved_quantity);
        $this->assertSame(7, $product->availableQuantity());
        $this->assertDatabaseCount('cart_items', 0);
        $this->assertDatabaseHas('order_status_histories', ['to_status' => 'PENDING_PAYMENT']);
    }

    public function test_free_delivery_over_threshold(): void
    {
        $this->assertSame('0.00', app(CheckoutService::class)->quote('600000.00')['delivery_fee']);
        $this->assertSame('5000.00', app(CheckoutService::class)->quote('1000.00')['delivery_fee']);
    }

    public function test_reserved_stock_cannot_be_sold_twice(): void
    {
        $product = Product::factory()->withStock(2)->create();
        $this->addToCart($product, 2);
        app(CheckoutService::class)->placeOrder($this->user, $this->address);

        $this->assertFalse($product->fresh()->isPurchasable(1));
    }

    public function test_checkout_rejects_items_that_became_ineligible(): void
    {
        $product = Product::factory()->create();
        $this->addToCart($product, 1);
        $product->forceFill(['regulatory_class' => 'CONTROLLED', 'compliance_status' => ComplianceStatus::PENDING_REVIEW])->save();

        Sanctum::actingAs($this->user);
        $this->postJson('/api/v1/checkout', ['address_id' => $this->address->id])->assertUnprocessable();
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_empty_cart_and_foreign_address_are_rejected(): void
    {
        Sanctum::actingAs($this->user);
        $this->postJson('/api/v1/checkout', ['address_id' => $this->address->id])->assertUnprocessable();

        $other = User::factory()->create()->addresses()->create(['recipient_name' => 'X', 'phone' => '1', 'line1' => 'x', 'city' => 'x', 'state' => 'x']);
        $this->addToCart(Product::factory()->create(), 1);
        $this->postJson('/api/v1/checkout', ['address_id' => $other->id])->assertNotFound();
    }

    public function test_on_order_items_are_not_reserved(): void
    {
        $product = Product::factory()->withStock(0)->availability(AvailabilityStatus::AVAILABLE_ON_ORDER)->create(['lead_time_days' => 14]);
        $this->addToCart($product, 5);
        $order = app(CheckoutService::class)->placeOrder($this->user, $this->address);

        $this->assertSame(OrderStatus::PENDING_PAYMENT, $order->status);
        $this->assertSame(0, $order->reservations()->count());
    }
}
