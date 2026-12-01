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

/** https://developer.flutterwave.com/docs — v3 amounts are in major units. */
class FlutterwaveGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'flutterwave';
    }

    public function initialize(Payment $payment, Order $order, string $callbackUrl): GatewayInit
    {
        $res = $this->http()->post('/payments', [
            'tx_ref' => $payment->reference,
            'amount' => (string) $payment->amount,
            'currency' => $payment->currency,
            'redirect_url' => $callbackUrl,
            'customer' => [
                'email' => $order->contact_email,
                'phonenumber' => $order->contact_phone,
                'name' => $order->shipping_address['recipient_name'] ?? $order->contact_email,
            ],
            'customizations' => ['title' => 'NEMART', 'description' => "Order {$order->reference}"],
            'meta' => ['order_id' => $order->id],
        ]);

        if (! $res->successful() || $res->json('status') !== 'success') {
            throw new BusinessRuleException('Payment could not be started: '.($res->json('message') ?? 'gateway error'));
        }

        return new GatewayInit($res->json('data.link'), null, $res->json('data') ?? []);
    }

    public function verify(Payment $payment): GatewayVerification
    {
        $res = $this->http()->get('/transactions/verify_by_reference', ['tx_ref' => $payment->reference]);

        if (! $res->successful() || $res->json('status') !== 'success') {
            return new GatewayVerification(PaymentStatus::PENDING, 0, $payment->currency, failureReason: $res->json('message'), raw: $res->json() ?? []);
        }

        $data = $res->json('data');
        $status = match ($data['status'] ?? null) {
            'successful' => PaymentStatus::SUCCESS,
            'failed' => PaymentStatus::FAILED,
            default => PaymentStatus::PENDING,
        };

        return new GatewayVerification(
            $status,
            Money::toMinor((string) ($data['amount'] ?? '0')),
            (string) ($data['currency'] ?? $payment->currency),
            isset($data['id']) ? (string) $data['id'] : null,
            $data['payment_type'] ?? null,
            $status === PaymentStatus::SUCCESS ? null : ($data['processor_response'] ?? null),
            $data,
        );
    }

    public function refund(Payment $payment, int $amountMinor): GatewayRefund
    {
        if (! $payment->gateway_reference) {
            return new GatewayRefund(false, message: 'Missing Flutterwave transaction id.');
        }

        $res = $this->http()->post("/transactions/{$payment->gateway_reference}/refund", ['amount' => Money::fromMinor($amountMinor)]);

        return new GatewayRefund(
            $res->successful() && $res->json('status') === 'success',
            $res->json('data.id') ? (string) $res->json('data.id') : null,
            $res->json('message'),
            $res->json() ?? [],
        );
    }

    public function verifyWebhookSignature(Request $request): bool
    {
        $hash = (string) config('payments.flutterwave.webhook_hash');
        $given = (string) $request->header('verif-hash');

        return $hash !== '' && $given !== '' && hash_equals($hash, $given);
    }

    public function parseWebhook(array $payload): ?WebhookEvent
    {
        $data = $payload['data'] ?? [];
        $event = $payload['event'] ?? ($payload['event.type'] ?? null);

        if (! isset($data['tx_ref'])) {
            return null;
        }

        return new WebhookEvent(($event ?? 'charge').':'.($data['id'] ?? $data['tx_ref']).':'.($data['status'] ?? ''), $event, (string) $data['tx_ref']);
    }

    private function http(): PendingRequest
    {
        $key = config('payments.flutterwave.secret_key');
        if (! $key) {
            throw new BusinessRuleException('Flutterwave is not configured (FLUTTERWAVE_SECRET_KEY missing).');
        }

        return Http::baseUrl(config('payments.flutterwave.base_url'))->withToken($key)->acceptJson()->timeout(config('payments.timeout'));
    }
}
