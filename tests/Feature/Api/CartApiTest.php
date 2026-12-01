<?php

namespace Tests\Feature\Api;

use App\Enums\ComplianceStatus;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** PRD §6.3 / §13.6 — cart validates stock, eligibility and totals server-side. */
class CartApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Sanctum::actingAs(User::factory()->create());
    }

    public function test_add_and_total_is_computed_server_side(): void
    {
        $a = Product::factory()->create(['price' => '1500.50']);
        $b = Product::factory()->create(['price' => '0.25']);

        $this->postJson('/api/v1/cart/items', ['product_id' => $a->id, 'quantity' => 3])->assertCreated();
        $this->postJson('/api/v1/cart/items', ['product_id' => $b->id, 'quantity' => 3])
            ->assertCreated()
            ->assertJsonPath('subtotal', '4502.25')
            ->assertJsonPath('item_count', 6)
            ->assertJsonPath('can_checkout', true);
    }

    public function test_cannot_add_more_than_available_stock(): void
    {
        $product = Product::factory()->withStock(2)->create();

        $this->postJson('/api/v1/cart/items', ['product_id' => $product->id, 'quantity' => 3])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'business_rule_violation');
    }

    public function test_cannot_add_unapproved_regulated_product(): void
    {
        $product = Product::factory()->regulated(ComplianceStatus::PENDING_REVIEW)->create();

        $this->postJson('/api/v1/cart/items', ['product_id' => $product->id])->assertUnprocessable();
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_item_that_becomes_ineligible_blocks_checkout(): void
    {
        $product = Product::factory()->create();
        $this->postJson('/api/v1/cart/items', ['product_id' => $product->id])->assertCreated();

        $product->forceFill(['availability' => 'DISCONTINUED'])->save();

        $this->getJson('/api/v1/cart')
            ->assertJsonPath('can_checkout', false)
            ->assertJsonPath('items.0.is_available', false)
            ->assertJsonPath('subtotal', '0.00');
    }

    public function test_users_cannot_touch_other_users_cart_items(): void
    {
        $product = Product::factory()->create();
        $itemId = $this->postJson('/api/v1/cart/items', ['product_id' => $product->id])->json('items.0.id');

        Sanctum::actingAs(User::factory()->create());
        $this->patchJson("/api/v1/cart/items/{$itemId}", ['quantity' => 2])->assertNotFound();
        $this->deleteJson("/api/v1/cart/items/{$itemId}")->assertNotFound();
    }
}
