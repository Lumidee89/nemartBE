<?php

namespace Tests\Feature\Operations;

use App\Exceptions\BusinessRuleException;
use App\Models\Promotion;
use App\Services\Cart\CartService;
use App\Services\Orders\OrderCancellationService;
use Laravel\Sanctum\Sanctum;

class PromotionTest extends OperationsTestCase
{
    private function promo(array $attrs = []): Promotion
    {
        return Promotion::create(['code' => 'save10', 'name' => '10% off', 'type' => 'PERCENT', 'value' => '10.00', ...$attrs]);
    }

    public function test_percent_code_discounts_goods_and_is_recorded(): void
    {
        $this->promo(['max_discount' => '150.00']);
        $order = $this->placeOrder([[$this->product(price: '1000.00'), 2]], 'SAVE10');

        $this->assertSame('150.00', $order->discount_total, 'capped at max_discount');
        $this->assertSame('1850.00', $order->total);
        $this->assertSame('SAVE10', $order->promotion_code);
        $this->assertSame(1, Promotion::first()->used_count);
    }

    public function test_quote_endpoint_validates_codes(): void
    {
        $this->promo(['type' => 'FIXED', 'value' => '500.00', 'min_subtotal' => '5000.00']);
        app(CartService::class)->add(app(CartService::class)->forUser($this->customer), $this->product(price: '1000.00'), 2);
        Sanctum::actingAs($this->customer);

        $this->getJson('/api/v1/checkout/quote?code=SAVE10')->assertUnprocessable()->assertJsonPath('message', fn ($m) => str_contains($m, 'Spend at least'));
        $this->getJson('/api/v1/checkout/quote?code=NOPE')->assertUnprocessable();
        $this->getJson('/api/v1/checkout/quote')->assertOk()->assertJsonPath('total', '2000.00');
    }

    public function test_limits_and_expiry_are_enforced(): void
    {
        $this->promo(['per_user_limit' => 1]);
        $this->placeOrder([[$this->product(), 1]], 'SAVE10');

        $this->expectException(BusinessRuleException::class);
        $this->placeOrder([[$this->product(), 1]], 'SAVE10');
    }

    public function test_expired_code_rejected(): void
    {
        $this->promo(['ends_at' => now()->subDay()]);
        $this->expectExceptionMessage('expired');
        $this->placeOrder([[$this->product(), 1]], 'SAVE10');
    }

    public function test_cancelling_unpaid_order_releases_redemption(): void
    {
        $this->promo(['usage_limit' => 1]);
        $order = $this->placeOrder([[$this->product(), 1]], 'SAVE10');
        app(OrderCancellationService::class)->cancel($order, $this->customer, 'changed mind');

        $this->assertSame(0, Promotion::first()->used_count);
        $this->assertDatabaseCount('promotion_redemptions', 0);
    }
}
