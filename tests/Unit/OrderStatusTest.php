<?php

namespace Tests\Unit;

use App\Enums\OrderStatus;
use PHPUnit\Framework\TestCase;

class OrderStatusTest extends TestCase
{
    public function test_valid_transitions(): void
    {
        $this->assertTrue(OrderStatus::PENDING_PAYMENT->canTransitionTo(OrderStatus::PAYMENT_CONFIRMED));
        $this->assertTrue(OrderStatus::SHIPPED->canTransitionTo(OrderStatus::DELIVERED));
    }

    public function test_invalid_transitions(): void
    {
        $this->assertFalse(OrderStatus::PENDING_PAYMENT->canTransitionTo(OrderStatus::SHIPPED));
        $this->assertFalse(OrderStatus::DELIVERED->canTransitionTo(OrderStatus::PROCESSING));
        $this->assertSame([], OrderStatus::CANCELLED->allowedTransitions());
    }
}
