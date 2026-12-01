<?php

namespace App\Services\Payments\Gateways;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\GatewayInit;
use App\Services\Payments\GatewayRefund;
use App\Services\Payments\GatewayVerification;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\WebhookEvent;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/**
 * Local-development stand-in for a real provider: sends the customer to a
 * signed NEMART page where they choose "pay" or "fail". Never used in
 * production (PaymentGatewayManager refuses it).
 */
class FakeGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'fake';
    }

    public function initialize(Payment $payment, Order $order, string $callbackUrl): GatewayInit
    {
        $url = URL::temporarySignedRoute('payments.fake.show', now()->addMinutes(60), [
            'payment' => $payment->id,
            'callback' => $callbackUrl,
        ]);

        return new GatewayInit($url);
    }

    public function verify(Payment $payment): GatewayVerification
    {
        $outcome = $payment->gateway_response['fake_outcome'] ?? null;

        return new GatewayVerification(
            match ($outcome) {
                'success' => PaymentStatus::SUCCESS,
                'failed' => PaymentStatus::FAILED,
                default => PaymentStatus::PENDING,
            },
            $outcome === 'success' ? Money::toMinor($payment->amount) : 0,
            $payment->currency,
            $outcome ? 'FAKE-'.$payment->reference : null,
            'test',
            $outcome === 'failed' ? 'Declined (test)' : null,
            ['fake_outcome' => $outcome],
        );
    }

    public function refund(Payment $payment, int $amountMinor): GatewayRefund
    {
        return new GatewayRefund(true, 'FAKE-RF-'.$payment->reference, 'Refunded (test)');
    }

    public function verifyWebhookSignature(Request $request): bool
    {
        return false; // the fake gateway never sends webhooks
    }

    public function parseWebhook(array $payload): ?WebhookEvent
    {
        return null;
    }
}
