<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;

/**
 * Contract every payment provider implements. The backend always verifies
 * payments server-side with the provider — client redirects and webhook
 * payloads are treated only as hints to go and verify.
 */
interface PaymentGateway
{
    public function name(): string;

    public function initialize(Payment $payment, Order $order, string $callbackUrl): GatewayInit;

    public function verify(Payment $payment): GatewayVerification;

    public function refund(Payment $payment, int $amountMinor): GatewayRefund;

    /** True only if the webhook request is authentically from the provider. */
    public function verifyWebhookSignature(Request $request): bool;

    /** Extracts an idempotency key + our payment reference from a webhook. */
    public function parseWebhook(array $payload): ?WebhookEvent;
}
