<?php

namespace Tests\Feature\Catalogue;

use App\Enums\AvailabilityStatus;
use App\Enums\ComplianceStatus;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** PRD §5.3 / §13.5 — unverified or unapproved products are never purchasable. */
class PurchasabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_in_stock_standard_product_is_purchasable(): void
    {
        $this->assertTrue(Product::factory()->create()->isPurchasable());
    }

    public function test_unverified_and_discontinued_products_are_not_purchasable(): void
    {
        $this->assertFalse(Product::factory()->availability(AvailabilityStatus::UNVERIFIED)->create()->isPurchasable());
        $this->assertFalse(Product::factory()->availability(AvailabilityStatus::DISCONTINUED)->create()->isPurchasable());
        $this->assertFalse(Product::factory()->availability(AvailabilityStatus::OUT_OF_STOCK)->create()->isPurchasable());
    }

    public function test_regulated_product_requires_approval(): void
    {
        $pending = Product::factory()->regulated(ComplianceStatus::PENDING_REVIEW)->create();
        $approved = Product::factory()->regulated(ComplianceStatus::APPROVED)->create();

        $this->assertFalse($pending->isPurchasable());
        $this->assertContains('This product requires compliance approval before it can be purchased.', $pending->purchaseBlockers());
        $this->assertTrue($approved->isPurchasable());
    }

    public function test_draft_products_are_not_purchasable(): void
    {
        $this->assertFalse(Product::factory()->draft()->create()->isPurchasable());
    }

    public function test_stock_bound_quantity_is_enforced_but_on_order_is_not(): void
    {
        $stocked = Product::factory()->withStock(3)->create();
        $this->assertTrue($stocked->isPurchasable(3));
        $this->assertFalse($stocked->isPurchasable(4));

        $onOrder = Product::factory()->withStock(0)->availability(AvailabilityStatus::AVAILABLE_ON_ORDER)->create(['lead_time_days' => 14]);
        $this->assertTrue($onOrder->isPurchasable(50));
    }
}
