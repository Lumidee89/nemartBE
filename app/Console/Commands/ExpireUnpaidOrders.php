<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\Orders\OrderCancellationService;
use App\Services\Payments\PaymentService;
use Illuminate\Console\Command;
use Throwable;

/**
 * Releases stock held by unpaid orders once their reservation window ends.
 * Before cancelling, any pending payment is verified with the gateway so a
 * last-second payment is never lost.
 */
class ExpireUnpaidOrders extends Command
{
    protected $signature = 'nemart:expire-unpaid-orders';

    protected $description = 'Verify pending payments, then cancel unpaid orders whose stock reservation expired';

    public function handle(PaymentService $payments, OrderCancellationService $cancellations): int
    {
        $expired = Order::query()
            ->where('status', OrderStatus::PENDING_PAYMENT)
            ->whereNotNull('reserved_until')
            ->where('reserved_until', '<', now())
            ->limit(200)
            ->get();

        $cancelled = 0;
        foreach ($expired as $order) {
            try {
                foreach ($order->payments()->where('status', PaymentStatus::PENDING)->get() as $payment) {
                    $payments->verify($payment);
                }

                if ($order->fresh()->status === OrderStatus::PENDING_PAYMENT) {
                    $cancellations->cancel($order, null, 'Payment window expired — stock released', 'system');
                    $cancelled++;
                }
            } catch (Throwable $e) {
                report($e);
                $this->error("{$order->reference}: {$e->getMessage()}");
            }
        }

        $this->info("Checked {$expired->count()} expired order(s); cancelled {$cancelled}.");

        return self::SUCCESS;
    }
}
