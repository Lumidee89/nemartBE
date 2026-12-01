<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Refund;
use App\Support\Money;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Payments & reconciliation overview for Finance. */
class PaymentController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $this->authorize('payments.view');

        $payments = Payment::query()->with('order:id,reference,status')
            ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->input('provider'), fn ($q, $p) => $q->where('provider', $p))
            ->when($request->string('q')->toString(), fn ($q, $t) => $q->where(fn ($w) => $w->where('reference', 'like', "%{$t}%")->orWhere('gateway_reference', 'like', "%{$t}%")))
            ->latest()->paginate(25)->withQueryString()
            ->through(fn (Payment $p) => [
                'id' => $p->id, 'reference' => $p->reference, 'provider' => $p->provider, 'status' => $p->status->value,
                'amount' => $p->amount, 'currency' => $p->currency, 'channel' => $p->channel,
                'gateway_reference' => $p->gateway_reference, 'failure_reason' => $p->failure_reason,
                'order' => $p->order ? ['id' => $p->order->id, 'reference' => $p->order->reference, 'status' => $p->order->status->value] : null,
                'created_at' => $p->created_at->toDayDateTimeString(),
                'verified_at' => $p->verified_at?->toDayDateTimeString(),
            ]);

        $captured = Payment::query()->whereIn('status', [PaymentStatus::SUCCESS, PaymentStatus::PARTIALLY_REFUNDED, PaymentStatus::REFUNDED])->pluck('amount');
        $refunded = Refund::query()->where('status', 'PROCESSED')->pluck('amount');
        $sum = fn ($amounts) => Money::fromMinor($amounts->sum(fn ($a) => Money::toMinor($a)));

        return Inertia::render('admin/payments', [
            'payments' => $payments,
            'summary' => [
                'captured' => $sum($captured),
                'refunded' => $sum($refunded),
                'net' => Money::fromMinor($captured->sum(fn ($a) => Money::toMinor($a)) - $refunded->sum(fn ($a) => Money::toMinor($a))),
                'pending' => Payment::query()->where('status', PaymentStatus::PENDING)->count(),
                'failed' => Payment::query()->whereIn('status', [PaymentStatus::FAILED, PaymentStatus::ABANDONED])->count(),
            ],
            'statuses' => PaymentStatus::options(),
            'filters' => $request->only(['status', 'provider', 'q']),
            'gateway' => config('payments.default'),
        ]);
    }
}
