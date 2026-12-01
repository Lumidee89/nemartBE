<?php

namespace Tests\Feature\Operations;

use App\Enums\FulfillmentStatus;
use App\Enums\OrderStatus;
use App\Models\ProcurementRecord;
use App\Models\Supplier;
use App\Models\User;

class ProcurementTest extends OperationsTestCase
{
    public function test_replenishment_receipt_adds_sellable_stock(): void
    {
        $staff = User::factory()->staff('procurement_manager')->create();
        $product = $this->product(stock: 1);
        $supplier = Supplier::factory()->create();

        $this->actingAs($staff)->post(route('admin.procurement.store'), [
            'supplier_id' => $supplier->id, 'product_id' => $product->id, 'description' => 'Restock', 'quantity' => 20, 'unit_cost' => '700.00',
        ])->assertSessionHasNoErrors();
        $record = ProcurementRecord::first();

        $this->actingAs($staff)->post(route('admin.procurement.transition', $record), ['action' => 'receive'])->assertSessionHas('error');
        $this->actingAs($staff)->post(route('admin.procurement.transition', $record), ['action' => 'order', 'supplier_reference' => 'SO-77']);
        $this->actingAs($staff)->post(route('admin.procurement.transition', $record), ['action' => 'receive']);

        $this->assertSame(21, $product->fresh()->stock_quantity);
        $this->assertSame('RECEIVED', $record->fresh()->status->value);
    }

    public function test_order_linked_procurement_advances_fulfillment_without_touching_stock(): void
    {
        $supplier = Supplier::factory()->create();
        $sourced = $this->product(stock: 0, attrs: ['availability' => 'AVAILABLE_ON_ORDER', 'lead_time_days' => 7, 'source' => 'THIRD_PARTY_SOURCED', 'supplier_id' => $supplier->id]);
        $order = $this->pay($this->placeOrder([[$sourced, 2]]));
        $this->assertSame(OrderStatus::PROCUREMENT_PENDING, $order->status);

        $staff = User::factory()->staff('procurement_manager')->create();
        $f = $order->fulfillments->first();
        $this->actingAs($staff)->post(route('admin.procurement.store'), [
            'supplier_id' => $supplier->id, 'product_id' => $sourced->id, 'fulfillment_id' => $f->id, 'description' => 'For order', 'quantity' => 2, 'unit_cost' => '800.00',
        ]);
        $record = ProcurementRecord::first();
        $this->assertSame($order->id, $record->order_id);

        $this->actingAs($staff)->post(route('admin.procurement.transition', $record), ['action' => 'order']);
        $this->actingAs($staff)->post(route('admin.procurement.transition', $record), ['action' => 'receive']);

        $this->assertSame(FulfillmentStatus::READY_FOR_DISPATCH, $f->fresh()->status);
        $this->assertSame(OrderStatus::READY_FOR_DISPATCH, $order->fresh()->status);
        $this->assertSame(0, $sourced->fresh()->stock_quantity, 'goods go to the customer, not general stock');
    }
}
