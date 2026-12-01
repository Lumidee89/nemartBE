<?php

namespace App\Services\Orders;

use App\Enums\FulfillmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Order;
use App\Models\User;
use App\Services\Inventory\ReservationService;
use App\Services\Payments\PaymentService;
use App\Services\Promotions\PromotionService;
use Illuminate\Support\Facades\DB;

class OrderCancellationService
{
    public function __construct(
        private readonly OrderStateMachine $states,
        private readonly ReservationService $reservations,
        private readonly PromotionService $promotions,
    ) {}

    /** Customer- or staff-initiated cancellation. Paid orders still need a refund by Finance. */
    public function cancel(Order $order, ?User $actor, string $reason, string $source = 'user'): Order
    {
        // The customer may have just paid in another tab. Ask the provider first so
        // we don't cancel (and release the stock of) an order that is actually paid.
        if ($order->status === OrderStatus::PENDING_PAYMENT) {
            foreach ($order->payments()->where('status', PaymentStatus::PENDING)->get() as $payment) {
                try {
                    app(PaymentService::class)->verify($payment);
                } catch (\Throwable $e) {
                    report($e); // provider unreachable: a late payment is still caught and flagged for staff
                }
            }
            if ($order->fresh()->status !== OrderStatus::PENDING_PAYMENT) {
                throw new BusinessRuleException("Payment for order {$order->reference} has just been confirmed, so it can no longer be cancelled online. Please contact support if you need help.");
            }
        }

        return DB::transaction(function () use ($order, $actor, $reason, $source) {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! $order->status->canTransitionTo(OrderStatus::CANCELLED)) {
                throw new BusinessRuleException("Order {$order->reference} can no longer be cancelled.");
            }

            $this->reservations->release($order);   // unpaid holds
            if ($order->status === OrderStatus::PENDING_PAYMENT) {
                $this->promotions->release($order);
            }
            $this->reservations->restock($order, $actor); // paid, not yet shipped

            $order->fulfillments()->whereNotIn('status', [FulfillmentStatus::SHIPPED, FulfillmentStatus::DELIVERED])
                ->update(['status' => FulfillmentStatus::CANCELLED]);

            // Pending payments are left untouched on purpose: if the customer did pay,
            // later verification records it as "received for inactive order" for refund.

            return $this->states->transition($order, OrderStatus::CANCELLED, $actor, $source, $reason);
        });
    }
}
