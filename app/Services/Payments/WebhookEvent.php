<?php

namespace App\Services\Payments;

final class WebhookEvent
{
    public function __construct(public readonly string $eventKey, public readonly ?string $type, public readonly ?string $reference) {}
}
