<?php

namespace App\Services\Payments;

final class GatewayInit
{
    public function __construct(public readonly string $authorizationUrl, public readonly ?string $gatewayReference = null, public readonly array $raw = []) {}
}
