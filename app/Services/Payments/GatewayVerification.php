<?php

namespace App\Services\Payments;

use App\Enums\PaymentStatus;

final class GatewayVerification
{
    public function __construct(
        public readonly PaymentStatus $status,
        public readonly int $amountMinor,
        public readonly string $currency,
        public readonly ?string $gatewayReference = null,
        public readonly ?string $channel = null,
        public readonly ?string $failureReason = null,
        public readonly array $raw = [],
    ) {}
}
