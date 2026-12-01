<?php

namespace App\Services\Orders;

use App\Enums\FulfillmentStatus;
use App\Enums\InventorySource;
use App\Enums\OrderStatus;
use App\Enums\ReservationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Fulfillment;
use App\Models\Order;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Fulfillment & Delivery module. Splits paid orders into internal tasks per
 * inventory source / supplier and rolls task progress up to the order.
 */
class FulfillmentService
{
    public function __construct(
        private readonly OrderStateMachine $states,
        private readonly AuditLogger $audit,
    ) {}

    /** Called once, when payment is confirmed. */
    public function createTasks(Order $order): void
    {
        $order->loadMissing('items');
        $reservedProductIds = $order->reservations()->where('status', ReservationStatus::CONSUMED)->pluck('product_id')->all();

        $groups = $order->items->groupBy(fn ($item) => $item->source->value.'|'.($item->supplier_id ?? 'nemtek'));
        $n = 1;

        foreach ($groups as $items) {
            $first = $items->first();
            $needsProcurement = $first->source === InventorySource::THIRD_PARTY_SOURCED
                || $items->contains(fn ($i) => ! in_array($i->product_id, $reservedProductIds, true));

            $fulfillment = new Fulfillment([
                'source' => $first->source,
                'supplier_id' => $first->supplier_id,
            ]);
            $fulfillment->reference = "{$order->reference}-F{$n}";
            $fulfillment->status = $needsProcurement ? FulfillmentStatus::PROCUREMENT_PENDING : FulfillmentStatus::PENDING;
            $order->fulfillments()->save($fulfillment);
            $order->items()->whereIn('id', $items->pluck('id'))->update(['fulfillment_id' => $fulfillment->id]);
            $n++;
        }
    }

    public function update(Fulfillment $fulfillment, array $data, User $actor): Fulfillment
    {
        return DB::transaction(function () use ($fulfillment, $data, $actor) {
            $fulfillment = Fulfillment::query()->lockForUpdate()->findOrFail($fulfillment->id);
            $before = $fulfillment->only(['status', 'carrier', 'tracking_number']);

            if (isset($data['status'])) {
                $to = FulfillmentStatus::from($data['status']);
                if ($to !== $fulfillment->status) {
                    if (! $fulfillment->status->canTransitionTo($to)) {
                        throw new BusinessRuleException("Fulfillment {$fulfillment->reference} cannot move from {$fulfillment->status->label()} to {$to->label()}.");
                    }
                    if ($to === FulfillmentStatus::SHIPPED && empty($data['carrier'] ?? $fulfillment->carrier)) {
                        throw new BusinessRuleException('Enter the carrier before marking as shipped.');
                    }
                    if ($to === FulfillmentStatus::READY_FOR_DISPATCH && $fulfillment->order->requires_compliance_check && empty($data['compliance_confirmed'])) {
                        throw new BusinessRuleException('This order contains regulated items — confirm buyer verification (EUC / licence) before dispatch.');
                    }
                    $fulfillment->status = $to;
                    $to === FulfillmentStatus::SHIPPED && $fulfillment->shipped_at = now();
                    $to === FulfillmentStatus::DELIVERED && $fulfillment->delivered_at = now();
                }
            }

            $fulfillment->fill(array_intersect_key($data, array_flip(['carrier', 'tracking_number', 'notes', 'assigned_to'])));
            $fulfillment->save();

            $this->audit->log('fulfillment.updated', $fulfillment->order, $before, $fulfillment->only(['status', 'carrier', 'tracking_number']), ['fulfillment' => $fulfillment->reference], $actor);

            $this->syncOrder($fulfillment->order->fresh(), $actor);

            return $fulfillment;
        });
    }

    /** Roll fulfillment task states up into the order status. */
    public function syncOrder(Order $order, ?User $actor = null): void
    {
        if (in_array($order->status, [OrderStatus::PENDING_PAYMENT, OrderStatus::CANCELLED, OrderStatus::REFUNDED, OrderStatus::DELIVERED], true)) {
            return;
        }

        $active = $order->fulfillments()->get()->reject(fn ($f) => $f->status === FulfillmentStatus::CANCELLED);
        if ($active->isEmpty()) {
            return;
        }

        $all = fn (array $statuses) => $active->every(fn ($f) => in_array($f->status, $statuses, true));

        $target = match (true) {
            $all([FulfillmentStatus::DELIVERED]) => OrderStatus::DELIVERED,
            $all([FulfillmentStatus::SHIPPED, FulfillmentStatus::DELIVERED]) => OrderStatus::SHIPPED,
            $all([FulfillmentStatus::READY_FOR_DISPATCH, FulfillmentStatus::SHIPPED, FulfillmentStatus::DELIVERED]) => OrderStatus::READY_FOR_DISPATCH,
            $active->contains(fn ($f) => $f->status === FulfillmentStatus::PROCUREMENT_PENDING) => OrderStatus::PROCUREMENT_PENDING,
            default => OrderStatus::PROCESSING,
        };

        if ($target === OrderStatus::PROCUREMENT_PENDING) {
            if ($order->status->canTransitionTo($target)) {
                $this->states->transition($order, $target, $actor, 'system', 'Awaiting procurement');
            }

            return;
        }

        $this->states->advanceTo($order, $target, $actor, 'system', 'Fulfillment progress');
    }
}
