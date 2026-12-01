<?php

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Order;
use App\Models\User;
use App\Notifications\OrderUpdated;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\StaffNotifier;

/**
 * The only place order status changes. Validates the transition against
 * OrderStatus::allowedTransitions() and records who/what caused it.
 */
class OrderStateMachine
{
    /** Forward path used when fulfillment progress advances an order. */
    private const FORWARD = [
        OrderStatus::PROCESSING,
        OrderStatus::READY_FOR_DISPATCH,
        OrderStatus::SHIPPED,
        OrderStatus::DELIVERED,
    ];

    private const CUSTOMER_MILESTONES = [
        OrderStatus::PAYMENT_CONFIRMED,
        OrderStatus::SHIPPED,
        OrderStatus::DELIVERED,
        OrderStatus::CANCELLED,
        OrderStatus::REFUNDED,
    ];

    public function __construct(private readonly AuditLogger $audit) {}

    public function transition(Order $order, OrderStatus $to, ?User $actor = null, string $source = 'user', ?string $note = null): Order
    {
        $from = $order->status;

        if ($from === $to) {
            return $order;
        }

        if (! $from->canTransitionTo($to)) {
            throw new BusinessRuleException("Order {$order->reference} cannot move from {$from->label()} to {$to->label()}.");
        }

        $order->status = $to;
        match ($to) {
            OrderStatus::CANCELLED => $order->cancelled_at = now(),
            OrderStatus::DELIVERED => $order->delivered_at = now(),
            OrderStatus::PAYMENT_CONFIRMED => $order->paid_at ??= now(),
            default => null,
        };
        $order->save();

        $order->history()->create([
            'from_status' => $from->value,
            'to_status' => $to->value,
            'actor_id' => $actor?->id,
            'source' => $source,
            'note' => $note,
        ]);

        $this->audit->log('order.status.'.strtolower($to->value), $order, ['status' => $from], ['status' => $to], array_filter(['source' => $source, 'note' => $note]), $actor);

        if (in_array($to, self::CUSTOMER_MILESTONES, true)) {
            $order->user->notify(new OrderUpdated($order, $to->value));
        }
        if ($to === OrderStatus::PAYMENT_CONFIRMED) {
            app(StaffNotifier::class)->notify('orders.manage', "New paid order {$order->reference}", '₦'.number_format((float) $order->total, 2).' — ready for fulfillment.', route('admin.orders.show', $order), 'order');
        }

        return $order;
    }

    /**
     * Step an order forward through the allowed path until it reaches $target
     * (e.g. PROCUREMENT_PENDING → READY_FOR_DISPATCH → SHIPPED).
     */
    public function advanceTo(Order $order, OrderStatus $target, ?User $actor = null, string $source = 'user', ?string $note = null): Order
    {
        $targetRank = array_search($target, self::FORWARD, true);
        if ($targetRank === false) {
            return $this->transition($order, $target, $actor, $source, $note);
        }

        foreach (self::FORWARD as $rank => $step) {
            if ($rank > $targetRank) {
                break;
            }
            $currentRank = array_search($order->status, self::FORWARD, true);
            if ($currentRank !== false && $currentRank >= $rank) {
                continue;
            }
            if ($order->status->canTransitionTo($step)) {
                $this->transition($order, $step, $actor, $source, $step === $target ? $note : null);
            }
        }

        return $order;
    }

    public function recordCreated(Order $order, ?User $actor): void
    {
        $order->history()->create(['from_status' => null, 'to_status' => $order->status->value, 'actor_id' => $actor?->id, 'source' => 'user', 'note' => 'Order placed']);
    }
}
