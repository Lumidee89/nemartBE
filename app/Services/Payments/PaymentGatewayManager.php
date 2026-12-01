<?php

namespace App\Services\Payments;

use App\Exceptions\BusinessRuleException;
use App\Services\Payments\Gateways\FakeGateway;
use App\Services\Payments\Gateways\FlutterwaveGateway;
use App\Services\Payments\Gateways\PaystackGateway;

class PaymentGatewayManager
{
    public function default(): PaymentGateway
    {
        return $this->driver(config('payments.default'));
    }

    public function driver(string $name): PaymentGateway
    {
        if ($name === 'fake' && app()->isProduction()) {
            throw new BusinessRuleException('The test payment gateway cannot be used in production.');
        }

        return match ($name) {
            'paystack' => app(PaystackGateway::class),
            'flutterwave' => app(FlutterwaveGateway::class),
            'fake' => app(FakeGateway::class),
            default => throw new BusinessRuleException("Unknown payment gateway [{$name}]."),
        };
    }
}
