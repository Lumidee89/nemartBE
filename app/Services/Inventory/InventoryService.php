<?php

namespace App\Services\Inventory;

use App\Enums\AvailabilityStatus;
use App\Enums\InventoryMovementType;
use App\Exceptions\BusinessRuleException;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\StaffNotifier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Inventory & Stock Movements module. Every stock change goes through here so
 * the ledger (inventory_movements) always explains the current balance.
 */
class InventoryService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function record(
        Product $product,
        InventoryMovementType $type,
        int $quantity,
        ?string $reason = null,
        ?User $actor = null,
        ?Model $reference = null,
    ): InventoryMovement {
        if ($quantity === 0) {
            throw new BusinessRuleException('Stock movement quantity cannot be zero.');
        }

        return DB::transaction(function () use ($product, $type, $quantity, $reason, $actor, $reference) {
            /** @var Product $locked */
            $locked = Product::query()->lockForUpdate()->findOrFail($product->getKey());

            $delta = $this->signedDelta($type, $quantity);
            $newBalance = $locked->stock_quantity + $delta;

            if ($newBalance < 0) {
                throw new BusinessRuleException("Insufficient stock for {$locked->sku}: on hand {$locked->stock_quantity}, requested {$quantity}.");
            }

            $previous = $locked->availability;
            $locked->stock_quantity = $newBalance;
            $locked->availability = $locked->deriveAvailability();
            $locked->save();

            $movement = $locked->inventoryMovements()->create([
                'type' => $type,
                'quantity' => $delta,
                'balance_after' => $newBalance,
                'reason' => $reason,
                'actor_id' => $actor?->getKey(),
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
            ]);

            $this->audit->log('inventory.'.strtolower($type->value), $locked, [
                'stock_quantity' => $newBalance - $delta,
                'availability' => $previous,
            ], [
                'stock_quantity' => $newBalance,
                'availability' => $locked->availability,
            ], ['reason' => $reason], $actor);

            if ($previous !== $locked->availability && in_array($locked->availability, [AvailabilityStatus::LOW_STOCK, AvailabilityStatus::OUT_OF_STOCK], true)) {
                app(StaffNotifier::class)->notify('inventory.manage', "{$locked->availability->label()}: {$locked->name}", "{$locked->sku} has {$newBalance} unit(s) on hand.", route('admin.products.edit', $locked), 'inventory');
            }

            $product->setRawAttributes($locked->getAttributes(), true);

            return $movement;
        });
    }

    /** RECEIPT/RETURN add stock, SALE removes; ADJUSTMENT keeps the caller's sign. */
    private function signedDelta(InventoryMovementType $type, int $quantity): int
    {
        return match ($type) {
            InventoryMovementType::RECEIPT, InventoryMovementType::RETURN => abs($quantity),
            InventoryMovementType::SALE => -abs($quantity),
            InventoryMovementType::ADJUSTMENT => $quantity,
            // Reservations are tracked on reserved_quantity in Phase 4 checkout.
            InventoryMovementType::RESERVATION, InventoryMovementType::RELEASE => throw new BusinessRuleException('Use the checkout reservation flow for reservations.'),
        };
    }
}
