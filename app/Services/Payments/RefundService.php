<?php

namespace App\Services\Payments;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use App\Notifications\OrderUpdated;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\StaffNotifier;
use App\Services\Orders\OrderStateMachine;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

/** Refunds & reconciliation (PRD §6.4). Finance permission required. */
class RefundService
{
    public function __construct(
        private readonly PaymentGatewayManager $gateways,
        private readonly OrderStateMachine $states,
        private readonly AuditLogger $audit,
        private readonly StaffNotifier $staff,
    ) {}

    /**
     * What can still be refunded: the captured amount minus refunds that are
     * processed or still in flight. Counting in-flight refunds is what stops a
     * double-clicked refund from going out twice.
     */
    public function refundableMinor(Order $order): int
    {
        $payment = $order->successfulPayment;

        return $payment ? max(0, Money::toMinor($payment->amount) - $this->committedMinor($payment)) : 0;
    }

    private function committedMinor(Payment $payment): int
    {
        return Refund::query()->where('payment_id', $payment->id)
            ->whereIn('status', [RefundStatus::PENDING, RefundStatus::PROCESSED])
            ->get(['amount'])->sum(fn (Refund $r) => Money::toMinor($r->amount));
    }

    public function refund(Order $order, string $amount, string $reason, User $actor): Refund
    {
        if (! $actor->hasPermission('refunds.manage')) {
            throw new BusinessRuleException('You are not allowed to issue refunds.');
        }

        $amountMinor = Money::toMinor($amount);

        // Reserve the amount under a row lock on the order: concurrent refund
        // requests queue here and each sees the others' pending refunds.
        [$refund, $payment] = DB::transaction(function () use ($order, $amountMinor, $reason, $actor) {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            $payment = $order->successfulPayment;
            $refundable = $this->refundableMinor($order);

            if (! $payment || $refundable === 0) {
                throw new BusinessRuleException('There is no captured payment left to refund on this order.');
            }
            if ($amountMinor <= 0 || $amountMinor > $refundable) {
                throw new BusinessRuleException('Refund amount must be between 0.01 and '.Money::fromMinor($refundable).'.');
            }

            $refund = Refund::create([
                'payment_id' => $payment->id,
                'order_id' => $order->id,
                'amount' => Money::fromMinor($amountMinor),
                'reason' => $reason,
                'requested_by' => $actor->id,
            ]);

            return [$refund, $payment];
        });

        try {
            $result = $this->gateways->driver($payment->provider)->refund($payment, $amountMinor);
        } catch (\Throwable $e) {
            $refund->forceFill(['status' => RefundStatus::FAILED, 'gateway_response' => ['error' => $e->getMessage()]])->save();
            throw $e;
        }

        $result = $this->gateways->driver($payment->provider)->refund($payment, $amountMinor);

        if (! $result->accepted) {
            $refund->forceFill(['status' => RefundStatus::FAILED, 'gateway_response' => $result->raw])->save();
            $this->audit->log('refund.failed', $order, meta: ['refund' => $refund->id, 'message' => $result->message], actor: $actor);

            throw new BusinessRuleException('The gateway rejected the refund: '.($result->message ?? 'unknown error'));
        }

        DB::transaction(function () use ($order, $payment, $refund, $result, $amountMinor, $actor) {
            $refund->forceFill([
                'status' => RefundStatus::PROCESSED,
                'gateway_reference' => $result->gatewayReference,
                'gateway_response' => $result->raw,
                'processed_at' => now(),
            ])->save();

            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            $refunded = Money::toMinor($order->refunded_total) + $amountMinor;
            $full = $refunded >= Money::toMinor($payment->amount);
            $status = $full ? PaymentStatus::REFUNDED : PaymentStatus::PARTIALLY_REFUNDED;

            $payment->forceFill(['status' => $status])->save();
            $order->forceFill(['refunded_total' => Money::fromMinor($refunded), 'payment_status' => $status])->save();

            if ($full && $order->status->canTransitionTo(OrderStatus::REFUNDED)) {
                $this->states->transition($order, OrderStatus::REFUNDED, $actor, 'user', $refund->reason);
            } else {
                $order->user->notify(new OrderUpdated($order, 'refund'));
            }

            $this->audit->log('refund.processed', $order, new: ['amount' => $refund->amount, 'full' => $full], meta: ['reason' => $refund->reason], actor: $actor);
        });

        return $refund;
    }

    /**
     * Refund a duplicate payment in full (called from the RefundDuplicatePayment
     * job). Safe to call repeatedly: it does nothing once a refund for the
     * payment is in flight or processed.
     */
    public function refundDuplicate(Payment $payment): ?Refund
    {
        $refund = DB::transaction(function () use ($payment) {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if (! $payment->is_duplicate || $payment->status !== PaymentStatus::SUCCESS || $this->committedMinor($payment) > 0) {
                return null;
            }

            return Refund::create([
                'payment_id' => $payment->id,
                'order_id' => $payment->order_id,
                'amount' => $payment->amount,
                'reason' => 'Automatic refund: duplicate payment for an order that was already paid',
                'is_automatic' => true,
                'requested_by' => null,
            ]);
        });

        if (! $refund) {
            return null;
        }

        $order = $payment->order;
        try {
            $result = $this->gateways->driver($payment->provider)->refund($payment, Money::toMinor($payment->amount));
        } catch (\Throwable $e) {
            // Mark failed so a retry can create a fresh attempt; the provider rejects
            // over-refunds if the first attempt did in fact go through.
            $refund->forceFill(['status' => RefundStatus::FAILED, 'gateway_response' => ['error' => $e->getMessage()]])->save();
            throw $e;
        }

        if (! $result->accepted) {
            $refund->forceFill(['status' => RefundStatus::FAILED, 'gateway_response' => $result->raw])->save();
            $this->audit->log('refund.duplicate_failed', $order, meta: ['payment' => $payment->reference, 'message' => $result->message]);
            $this->staff->notify('refunds.manage', "Action needed: refund duplicate payment on {$order->reference}",
                "The automatic refund of {$payment->currency} {$payment->amount} ({$payment->reference}) was rejected: ".($result->message ?? 'unknown error').'. Refund it manually.',
                route('admin.orders.show', $order));

            return $refund;
        }

        DB::transaction(function () use ($refund, $payment, $result) {
            $refund->forceFill([
                'status' => RefundStatus::PROCESSED,
                'gateway_reference' => $result->gatewayReference,
                'gateway_response' => $result->raw,
                'processed_at' => now(),
            ])->save();
            // Only the duplicate payment changes; the order keeps its original payment.
            $payment->forceFill(['status' => PaymentStatus::REFUNDED])->save();
        });

        $this->audit->log('refund.duplicate_processed', $order, new: ['payment' => $payment->reference, 'amount' => $payment->amount]);
        $order->user->notify(new OrderUpdated($order, 'duplicate_refund'));

        return $refund;
    }
}
