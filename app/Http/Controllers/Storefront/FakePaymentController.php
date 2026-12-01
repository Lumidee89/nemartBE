<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/** Hosted page for the local "fake" gateway. Disabled in production. */
class FakePaymentController extends Controller
{
    public function show(Request $request, Payment $payment): Response
    {
        $this->guard($request, $payment);

        return Inertia::render('storefront/fake-pay', [
            'payment' => ['reference' => $payment->reference, 'amount' => $payment->amount, 'currency' => $payment->currency],
            'order' => $payment->order->only(['reference', 'contact_email']),
            'actionUrl' => URL::temporarySignedRoute('payments.fake.complete', now()->addMinutes(30), [
                'payment' => $payment->id,
                'callback' => $request->query('callback'),
            ]),
        ]);
    }

    public function complete(Request $request, Payment $payment): RedirectResponse
    {
        $this->guard($request, $payment);
        $outcome = $request->validate(['outcome' => ['required', 'in:success,failed']])['outcome'];

        $payment->forceFill(['gateway_response' => ['fake_outcome' => $outcome]])->save();

        $callback = (string) $request->query('callback');
        $separator = str_contains($callback, '?') ? '&' : '?';

        return redirect()->away($callback.$separator.'reference='.urlencode($payment->reference));
    }

    private function guard(Request $request, Payment $payment): void
    {
        abort_if(app()->isProduction() || $payment->provider !== 'fake', 404);
        abort_unless($payment->status === PaymentStatus::PENDING, 410, 'This payment is no longer pending.');

        // Only ever redirect back to this application (no open redirect).
        abort_unless(Str::startsWith((string) $request->query('callback'), url('/')), 400);
    }
}
