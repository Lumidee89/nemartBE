<?php

namespace App\Jobs;

use App\Models\Payment;
use App\Services\Payments\RefundService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Refunds a duplicate payment in full. Idempotent; retried on provider errors. */
class RefundDuplicatePayment implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [60, 300, 900, 3600];

    public function __construct(public string $paymentId) {}

    public function uniqueId(): string
    {
        return $this->paymentId;
    }

    public function handle(RefundService $refunds): void
    {
        $payment = Payment::query()->find($this->paymentId);
        if ($payment) {
            $refunds->refundDuplicate($payment);
        }
    }
}
