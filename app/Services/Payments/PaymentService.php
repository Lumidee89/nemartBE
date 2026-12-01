<?php

namespace App\Services\Payments;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\BusinessRuleException;
use App\Jobs\RefundDuplicatePayment;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Services\Audit\AuditLogger;
use App\Services\Inventory\ReservationService;
use App\Services\Notifications\StaffNotifier;
use App\Services\Orders\FulfillmentService;
use App\Services\Orders\OrderStateMachine;
use App\Support\Money;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Payments module: initiation, server-side verification, webhooks.
 * Confirmation is idempotent — redirect callback, webhook and the expiry job
 * can all race to confirm the same payment and only one takes effect.
 */
class PaymentService
{
    public function __construct(
        private readonly PaymentGatewayManager $gateways,
        private readonly OrderStateMachine $states,
        private readonly ReservationService $reservations,
        private readonly FulfillmentService $fulfillment,
        private readonly AuditLogger $audit,
        private readonly StaffNotifier $staff,
    ) {}

    /** How long an unfinished checkout link is reused before a fresh one is created. */
    public const REUSE_PENDING_HOURS = 12;

    /**
     * Start (or resume) paying for an order.
     *
     * One live checkout per order: if an earlier attempt is still open with the
     * provider, the customer is sent back to that same checkout instead of a new
     * one, so they can never complete two transactions for one order. Concurrent
     * calls for the same order are serialised with a lock.
     */
    public function initiate(Order $order, string $callbackUrl): Payment
    {
        return Cache::lock("payments:initiate:{$order->id}", 60)->block(20, function () use ($order, $callbackUrl) {
            $order = $order->fresh();
            $this->assertPayable($order);

            $gateway = $this->gateways->default();

            if ($open = $this->openAttempt($order, $gateway->name())) {
                $open = $this->verifySafely($open);
                if ($open->status === PaymentStatus::PENDING) {
                    $this->audit->log('payment.resumed', $order, new: ['payment' => $open->reference], actor: $order->user);

                    return $open;
                }
                if ($open->status === PaymentStatus::SUCCESS) {
                    throw new BusinessRuleException('This order has already been paid. Thank you!');
                }
                $this->assertPayable($order->fresh()); // failed/abandoned: start a new attempt
            }

            $payment = $order->payments()->create([
                'provider' => $gateway->name(),
                'amount' => $order->total,
                'currency' => $order->currency,
            ]);

            try {
                $init = $gateway->initialize($payment, $order, $callbackUrl);
            } catch (\Throwable $e) {
                // Nothing was created at the provider; don't leave a dangling attempt.
                $payment->forceFill(['status' => PaymentStatus::FAILED, 'failure_reason' => 'Could not start checkout'])->save();
                throw $e;
            }
            $payment->forceFill(['authorization_url' => $init->authorizationUrl, 'gateway_reference' => $init->gatewayReference])->save();

            $this->audit->log('payment.initiated', $order, new: ['payment' => $payment->reference, 'provider' => $payment->provider], actor: $order->user);

            return $payment;
        });
    }

    private function assertPayable(Order $order): void
    {
        if ($order->successfulPayment()->exists()) {
            throw new BusinessRuleException('This order has already been paid. Thank you!');
        }
        if (! $order->canBePaid()) {
            throw new BusinessRuleException($order->awaitingPayment()
                ? 'This order\'s reservation has expired. Please place the order again.'
                : 'This order is not awaiting payment.');
        }
    }

    /** The most recent unfinished attempt that can be resumed as-is. */
    private function openAttempt(Order $order, string $provider): ?Payment
    {
        return $order->payments()
            ->where('status', PaymentStatus::PENDING)
            ->where('provider', $provider)
            ->whereNotNull('authorization_url')
            ->where('created_at', '>', now()->subHours(self::REUSE_PENDING_HOURS))
            ->get()
            ->first(fn (Payment $p) => Money::toMinor($p->amount) === Money::toMinor($order->total) && $p->currency === $order->currency);
    }

    /** Verify, but if the provider can't be reached, treat the attempt as still open. */
    private function verifySafely(Payment $payment): Payment
    {
        try {
            return $this->verify($payment);
        } catch (\Throwable $e) {
            report($e);

            return $payment;
        }
    }

    /** Ask the provider for the truth and apply it. Safe to call repeatedly. */
    public function verify(Payment $payment): Payment
    {
        if ($payment->status !== PaymentStatus::PENDING) {
            return $payment;
        }

        $result = $this->gateways->driver($payment->provider)->verify($payment);

        return match ($result->status) {
            PaymentStatus::SUCCESS => $this->confirm($payment, $result),
            PaymentStatus::FAILED, PaymentStatus::ABANDONED => $this->markUnsuccessful($payment, $result),
            default => $payment,
        };
    }

    public function verifyByReference(string $reference): Payment
    {
        return $this->verify(Payment::query()->where('reference', $reference)->firstOrFail());
    }

    /** @return array{status: int, message: string} */
    public function handleWebhook(string $provider, Request $request): array
    {
        $gateway = $this->gateways->driver($provider);

        if (! $gateway->verifyWebhookSignature($request)) {
            Log::warning("Rejected {$provider} webhook with invalid signature", ['ip' => $request->ip()]);

            return ['status' => 401, 'message' => 'Invalid signature'];
        }

        $payload = $request->json()->all();
        $event = $gateway->parseWebhook($payload);
        if (! $event) {
            return ['status' => 200, 'message' => 'Ignored'];
        }

        try {
            $record = PaymentEvent::create([
                'provider' => $provider,
                'event_key' => $event->eventKey,
                'event_type' => $event->type,
                'reference' => $event->reference,
                'payload' => $payload,
            ]);
        } catch (UniqueConstraintViolationException) {
            return ['status' => 200, 'message' => 'Duplicate event'];
        }

        $payment = Payment::query()->where('reference', $event->reference)->where('provider', $provider)->first();
        if (! $payment) {
            $record->update(['processed_at' => now(), 'result' => 'unknown_reference']);

            return ['status' => 200, 'message' => 'Unknown reference'];
        }

        // Never trust the payload — re-verify with the provider's API.
        $payment = $this->verify($payment);
        $record->update(['processed_at' => now(), 'result' => $payment->status->value]);

        return ['status' => 200, 'message' => 'OK'];
    }

    private function confirm(Payment $payment, GatewayVerification $result): Payment
    {
        return DB::transaction(function () use ($payment, $result) {
            /** @var Payment $locked */
            $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($locked->status !== PaymentStatus::PENDING) {
                return $locked; // another process already confirmed it
            }

            $order = Order::query()->lockForUpdate()->findOrFail($locked->order_id);

            // Guard against tampered/under-paid transactions.
            if ($result->amountMinor < Money::toMinor($locked->amount) || strtoupper($result->currency) !== strtoupper($locked->currency)) {
                $locked->forceFill([
                    'status' => PaymentStatus::FAILED,
                    'failure_reason' => 'Amount or currency mismatch',
                    'gateway_reference' => $result->gatewayReference,
                    'gateway_response' => $result->raw,
                    'verified_at' => now(),
                ])->save();
                $this->audit->log('payment.amount_mismatch', $order, meta: ['payment' => $locked->reference, 'paid_minor' => $result->amountMinor, 'currency' => $result->currency]);

                return $locked;
            }

            $locked->forceFill([
                'status' => PaymentStatus::SUCCESS,
                'gateway_reference' => $result->gatewayReference,
                'channel' => $result->channel,
                'gateway_response' => $result->raw,
                'verified_at' => now(),
            ])->save();

            // A second successful payment for an order that is already paid (e.g. two
            // checkout tabs): flag it and refund it automatically.
            $alreadyPaid = Payment::query()->where('order_id', $order->id)->whereKeyNot($locked->id)
                ->where('is_duplicate', false)
                ->whereIn('status', [PaymentStatus::SUCCESS, PaymentStatus::PARTIALLY_REFUNDED, PaymentStatus::REFUNDED])
                ->exists();
            if ($alreadyPaid) {
                $locked->forceFill(['is_duplicate' => true])->save();
                $this->audit->log('payment.duplicate', $order, meta: ['payment' => $locked->reference, 'amount' => $locked->amount]);
                RefundDuplicatePayment::dispatch($locked->id)->afterCommit();
                DB::afterCommit(fn () => $this->staff->notify('refunds.manage', "Duplicate payment on {$order->reference}",
                    "A second payment of {$locked->currency} {$locked->amount} ({$locked->reference}) was received. It is being refunded automatically.",
                    route('admin.orders.show', $order)));

                return $locked;
            }

            if ($order->status !== OrderStatus::PENDING_PAYMENT) {
                // Paid after the hold expired/cancelled — needs a human (refund or re-instate).
                $order->forceFill(['payment_status' => PaymentStatus::SUCCESS])->save();
                $this->audit->log('payment.received_for_inactive_order', $order, meta: ['payment' => $locked->reference, 'order_status' => $order->status->value]);
                DB::afterCommit(fn () => $this->staff->notify('refunds.manage', "Payment received for {$order->status->value} order {$order->reference}",
                    "{$locked->currency} {$locked->amount} ({$locked->reference}) arrived after the order was {$order->status->value}. Refund the customer or reinstate the order.",
                    route('admin.orders.show', $order)));

                return $locked;
            }

            $order->forceFill(['payment_status' => PaymentStatus::SUCCESS, 'reserved_until' => null])->save();
            $this->states->transition($order, OrderStatus::PAYMENT_CONFIRMED, null, 'gateway', "Paid via {$locked->provider} ({$locked->reference})");
            $this->reservations->consume($order);
            $this->fulfillment->createTasks($order);
            $this->fulfillment->syncOrder($order->fresh());

            $this->audit->log('payment.confirmed', $order, new: ['payment' => $locked->reference, 'amount' => $locked->amount]);

            return $locked;
        });
    }

    private function markUnsuccessful(Payment $payment, GatewayVerification $result): Payment
    {
        $payment->forceFill([
            'status' => $result->status,
            'failure_reason' => $result->failureReason,
            'gateway_response' => $result->raw,
            'verified_at' => now(),
        ])->save();

        return $payment;
    }
}
