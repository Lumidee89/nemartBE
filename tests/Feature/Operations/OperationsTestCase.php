<?php

namespace Tests\Feature\Operations;

use App\Models\Address;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Cart\CartService;
use App\Services\Orders\CheckoutService;
use App\Services\Orders\FulfillmentService;
use App\Services\Payments\PaymentService;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class OperationsTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $customer;

    protected Address $address;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessControlSeeder::class);
        config(['payments.default' => 'fake', 'nemart.delivery.flat_fee' => '0.00']);
        $this->customer = User::factory()->create();
        $this->address = $this->customer->addresses()->create(['recipient_name' => 'Ada', 'phone' => '0800', 'line1' => '1 Road', 'city' => 'Ikeja', 'state' => 'Lagos']);
    }

    protected function placeOrder(array $lines, ?string $code = null): Order
    {
        $cart = app(CartService::class)->forUser($this->customer);
        foreach ($lines as [$product, $qty]) {
            app(CartService::class)->add($cart, $product, $qty);
        }

        return app(CheckoutService::class)->placeOrder($this->customer, $this->address, null, $code);
    }

    protected function pay(Order $order): Order
    {
        $payment = app(PaymentService::class)->initiate($order->fresh(), 'http://localhost/cb');
        $payment->forceFill(['gateway_response' => ['fake_outcome' => 'success']])->save();
        app(PaymentService::class)->verify($payment);

        return $order->fresh();
    }

    protected function deliver(Order $order): Order
    {
        $staff = User::factory()->staff('order_manager')->create();
        foreach ($order->fresh()->fulfillments as $f) {
            $svc = app(FulfillmentService::class);
            if ($f->status->value === 'PROCUREMENT_PENDING') {
                $svc->update($f, ['status' => 'READY_FOR_DISPATCH', 'compliance_confirmed' => true], $staff);
            } else {
                $svc->update($f, ['status' => 'READY_FOR_DISPATCH', 'compliance_confirmed' => true], $staff);
            }
            $svc->update($f->fresh(), ['status' => 'SHIPPED', 'carrier' => 'GIG'], $staff);
            $svc->update($f->fresh(), ['status' => 'DELIVERED'], $staff);
        }

        return $order->fresh();
    }

    protected function product(int $stock = 10, string $price = '1000.00', array $attrs = []): Product
    {
        return Product::factory()->withStock($stock)->create(['price' => $price, ...$attrs]);
    }
}
