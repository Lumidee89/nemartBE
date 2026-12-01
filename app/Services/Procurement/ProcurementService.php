<?php

namespace App\Services\Procurement;

use App\Enums\FulfillmentStatus;
use App\Enums\InventoryMovementType;
use App\Enums\ProcurementStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Fulfillment;
use App\Models\ProcurementRecord;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Inventory\InventoryService;
use App\Services\Orders\FulfillmentService;
use Illuminate\Support\Facades\DB;

/**
 * Procurement module (PRD §6.6). A record is either stock replenishment
 * (received into sellable inventory) or tied to a customer order's
 * fulfillment task (goods go to that customer, not into general stock).
 */
class ProcurementService
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly FulfillmentService $fulfillment,
        private readonly AuditLogger $audit,
    ) {}

    public function create(array $data, User $actor): ProcurementRecord
    {
        if (! empty($data['fulfillment_id'])) {
            $fulfillment = Fulfillment::query()->findOrFail($data['fulfillment_id']);
            $data['order_id'] = $fulfillment->order_id;
        }

        $record = ProcurementRecord::create([...$data, 'created_by' => $actor->id]);
        $this->audit->log('procurement.created', $record, new: $record->only(['reference', 'supplier_id', 'quantity', 'unit_cost']), actor: $actor);

        return $record;
    }

    public function markOrdered(ProcurementRecord $record, User $actor, ?string $supplierReference = null): ProcurementRecord
    {
        $this->guard($record, [ProcurementStatus::DRAFT]);
        $record->forceFill(['status' => ProcurementStatus::ORDERED, 'ordered_at' => now(), 'supplier_reference' => $supplierReference ?? $record->supplier_reference])->save();
        $this->audit->log('procurement.ordered', $record, actor: $actor);

        return $record;
    }

    public function receive(ProcurementRecord $record, User $actor): ProcurementRecord
    {
        $this->guard($record, [ProcurementStatus::ORDERED]);

        return DB::transaction(function () use ($record, $actor) {
            $record->forceFill(['status' => ProcurementStatus::RECEIVED, 'received_at' => now()])->save();

            if ($record->fulfillment_id === null && $record->product_id) {
                // Replenishment — becomes sellable stock.
                $this->inventory->record($record->product, InventoryMovementType::RECEIPT, $record->quantity, "Procurement {$record->reference}", $actor, $record);
            }

            if ($record->fulfillment_id) {
                $this->advanceFulfillmentIfComplete($record->fulfillment, $actor);
            }

            $this->audit->log('procurement.received', $record, actor: $actor);

            return $record;
        });
    }

    public function cancel(ProcurementRecord $record, User $actor): ProcurementRecord
    {
        $this->guard($record, [ProcurementStatus::DRAFT, ProcurementStatus::ORDERED]);
        $record->forceFill(['status' => ProcurementStatus::CANCELLED])->save();
        $this->audit->log('procurement.cancelled', $record, actor: $actor);

        return $record;
    }

    /** When all procurement for a fulfillment task has arrived, it can be dispatched. */
    private function advanceFulfillmentIfComplete(Fulfillment $fulfillment, User $actor): void
    {
        if ($fulfillment->status !== FulfillmentStatus::PROCUREMENT_PENDING) {
            return;
        }

        $outstanding = ProcurementRecord::query()->where('fulfillment_id', $fulfillment->id)
            ->whereIn('status', [ProcurementStatus::DRAFT, ProcurementStatus::ORDERED])->exists();

        // Regulated orders still need a human compliance confirmation before dispatch.
        if (! $outstanding && ! $fulfillment->order->requires_compliance_check) {
            $this->fulfillment->update($fulfillment, ['status' => FulfillmentStatus::READY_FOR_DISPATCH->value], $actor);
        }
    }

    /** @param list<ProcurementStatus> $allowed */
    private function guard(ProcurementRecord $record, array $allowed): void
    {
        if (! in_array($record->status, $allowed, true)) {
            throw new BusinessRuleException("Procurement {$record->reference} is {$record->status->label()} and can't be changed that way.");
        }
    }
}
