<?php

namespace App\Notifications;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Support\Money;

/** Customer-facing order milestones: placed, paid, shipped, delivered, cancelled, refunded. */
class OrderUpdated extends NemartNotification
{
    public function __construct(public Order $order, public string $event)
    {
        parent::__construct();
    }

    protected function content(object $notifiable): array
    {
        $ref = $this->order->reference;
        $total = '₦'.number_format(Money::toMinor($this->order->total) / 100, 2);

        [$title, $body] = match ($this->event) {
            'placed' => ["Order {$ref} received", "We've reserved your items. Complete payment of {$total} to confirm your order."],
            OrderStatus::PAYMENT_CONFIRMED->value => ["Payment confirmed for {$ref}", "Thank you! We've received {$total} and are preparing your order."],
            OrderStatus::SHIPPED->value => ["Order {$ref} has shipped", 'Your order is on its way. Track delivery from your account.'],
            OrderStatus::DELIVERED->value => ["Order {$ref} delivered", 'Your order has been delivered. We hope you love it — reviews help other buyers.'],
            OrderStatus::CANCELLED->value => ["Order {$ref} cancelled", 'Your order was cancelled. If you were charged, a refund will be processed.'],
            'duplicate_refund' => ["We refunded a duplicate payment for {$ref}", 'We received more than one payment for this order and have refunded the extra one to your original payment method. Your order is not affected.'],
            OrderStatus::REFUNDED->value, 'refund' => ["Refund processed for {$ref}", 'A refund has been issued to your original payment method.'],
            default => ["Update on order {$ref}", "Your order is now {$this->order->status->label()}."],
        };

        return ['title' => $title, 'body' => $body, 'url' => route('orders.show', $this->order), 'kind' => 'order', 'data' => ['order_id' => $this->order->id]];
    }
}
