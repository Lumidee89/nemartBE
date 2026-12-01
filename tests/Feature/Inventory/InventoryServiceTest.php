<?php

namespace Tests\Feature\Inventory;

use App\Enums\AvailabilityStatus;
use App\Enums\InventoryMovementType;
use App\Exceptions\BusinessRuleException;
use App\Models\Product;
use App\Services\Inventory\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_movements_update_balance_ledger_and_availability(): void
    {
        $product = Product::factory()->withStock(0)->availability(AvailabilityStatus::OUT_OF_STOCK)->create(['low_stock_threshold' => 5]);
        $svc = app(InventoryService::class);

        $svc->record($product, InventoryMovementType::RECEIPT, 4, 'PO-1');
        $this->assertSame(4, $product->stock_quantity);
        $this->assertSame(AvailabilityStatus::LOW_STOCK, $product->availability);

        $svc->record($product, InventoryMovementType::RECEIPT, 20, 'PO-2');
        $this->assertSame(AvailabilityStatus::IN_STOCK, $product->fresh()->availability);

        $svc->record($product, InventoryMovementType::ADJUSTMENT, -24, 'Stock count');
        $this->assertSame(AvailabilityStatus::OUT_OF_STOCK, $product->fresh()->availability);

        $this->assertSame([4, 20, -24], $product->inventoryMovements()->reorder('created_at')->pluck('quantity')->all());
        $this->assertSame(0, (int) $product->inventoryMovements()->sum('quantity'));
    }

    public function test_stock_cannot_go_negative(): void
    {
        $product = Product::factory()->withStock(2)->create();

        $this->expectException(BusinessRuleException::class);
        app(InventoryService::class)->record($product, InventoryMovementType::SALE, 3);
    }

    public function test_manual_statuses_are_not_overridden(): void
    {
        $product = Product::factory()->withStock(0)->availability(AvailabilityStatus::DISCONTINUED)->create();
        app(InventoryService::class)->record($product, InventoryMovementType::RECEIPT, 10);

        $this->assertSame(AvailabilityStatus::DISCONTINUED, $product->fresh()->availability);
    }
}
