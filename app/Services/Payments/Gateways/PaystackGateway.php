<?php

namespace App\Services\Payments\Gateways;

use App\Enums\PaymentStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\GatewayInit;
use App\Services\Payments\GatewayRefund;
use App\Services\Payments\GatewayVerification;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\WebhookEvent;
use App\Support\Money;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/** https://paystack.com/docs/api — amounts are in kobo. */
class PaystackGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'paystack';
    }

    public function initialize(Payment $payment, Order $order, string $callbackUrl): GatewayInit
    {
        $res = $this->http()->post('/transaction/initialize', [
            'email' => $order->contact_email,
            'amount' => Money::toMinor($payment->amount),
            'currency' => $payment->currency,
            'reference' => $payment->reference,
            'callback_url' => $callbackUrl,
            'metadata' => ['order_reference' => $order->reference, 'order_id' => $order->id],
        ]);

        if (! $res->successful() || ! $res->json('status')) {
            throw new BusinessRuleException('Payment could not be started: '.($res->json('message') ?? 'gateway error'));
        }

        return new GatewayInit($res->json('data.authorization_url'), null, $res->json('data') ?? []);
    }

    public function verify(Payment $payment): GatewayVerification
    {
        $res = $this->http()->get('/transaction/verify/'.rawurlencode($payment->reference));

        if (! $res->successful() || ! $res->json('status')) {
            return new GatewayVerification(PaymentStatus::PENDING, 0, $payment->currency, failureReason: $res->json('message'), raw: $res->json() ?? []);
        }

        $data = $res->json('data');
        // Paystack reports a not-yet-paid transaction as "abandoned", but the customer
        // can still complete it later — so only failed/reversed are final failures.
        $status = match ($data['status'] ?? null) {
            'success' => PaymentStatus::SUCCESS,
            'failed', 'reversed' => PaymentStatus::FAILED,
            default => PaymentStatus::PENDING, // abandoned, ongoing, pending, processing, queued
        };

        return new GatewayVerification(
            $status,
            (int) ($data['amount'] ?? 0),
            (string) ($data['currency'] ?? $payment->currency),
            isset($data['id']) ? (string) $data['id'] : null,
            $data['channel'] ?? null,
            $status === PaymentStatus::SUCCESS ? null : ($data['gateway_response'] ?? null),
            $data,
        );
    }

    public function refund(Payment $payment, int $amountMinor): GatewayRefund
    {
        $res = $this->http()->post('/refund', [
            'transaction' => $payment->gateway_reference ?? $payment->reference,
            'amount' => $amountMinor,
        ]);

        return new GatewayRefund(
            $res->successful() && (bool) $res->json('status'),
            $res->json('data.id') ? (string) $res->json('data.id') : null,
            $res->json('message'),
            $res->json() ?? [],
        );
    }

    public function verifyWebhookSignature(Request $request): bool
    {
        $secret = (string) config('payments.paystack.secret_key');
        $signature = (string) $request->header('x-paystack-signature');

        return $secret !== '' && $signature !== ''
            && hash_equals(hash_hmac('sha512', $request->getContent(), $secret), $signature);
    }

    public function parseWebhook(array $payload): ?WebhookEvent
    {
        $event = $payload['event'] ?? null;
        $data = $payload['data'] ?? [];

        if (! $event || ! isset($data['reference'])) {
            return null;
        }

        return new WebhookEvent($event.':'.($data['id'] ?? $data['reference']), $event, (string) $data['reference']);
    }

    private function http(): PendingRequest
    {
        $key = config('payments.paystack.secret_key');
        if (! $key) {
            throw new BusinessRuleException('Paystack is not configured (PAYSTACK_SECRET_KEY missing).');
        }

        return Http::baseUrl(config('payments.paystack.base_url'))->withToken($key)->acceptJson()->timeout(config('payments.timeout'));
    }
}
