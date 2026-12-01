<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\PaymentStatus;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Where the gateway sends the customer back. The redirect itself proves
 * nothing — we verify with the provider before showing a result.
 */
class PaymentCallbackController extends Controller
{
    /** Web checkout: back to the order page. */
    public function __invoke(Request $request, PaymentService $payments): Response|RedirectResponse
    {
        [$payment, $order, $message] = $this->resolve($request, $payments);

        if ($request->user()?->id === $order->user_id) {
            return redirect()->route('orders.show', $order)->with($payment->status === PaymentStatus::SUCCESS ? 'success' : 'error', $message);
        }

        // A browser where the customer isn't signed in.
        return Inertia::render('storefront/payment-result', [
            'status' => $payment->status->value,
            'message' => $message,
            'reference' => $order->reference,
        ]);
    }

    /**
     * Mobile checkout: hand the customer back to the app via its URL scheme
     * (nemart://payment?...). The app's in-app browser session closes on this
     * redirect and the app then confirms the status through the authenticated API,
     * so nothing in the link is trusted.
     */
    public function app(Request $request, PaymentService $payments): HttpResponse
    {
        [$payment, $order, $message] = $this->resolve($request, $payments);

        $returnUrl = config('nemart.app_scheme').'://payment?'.http_build_query([
            'reference' => $payment->reference,
            'status' => $payment->status->value,
            'order' => $order->id,
        ]);

        return response()->view('payment-return', [
            'returnUrl' => $returnUrl,
            'message' => $message,
            'success' => $payment->status === PaymentStatus::SUCCESS,
        ])->header('Cache-Control', 'no-store');
    }

    /** @return array{0: Payment, 1: Order, 2: string} */
    private function resolve(Request $request, PaymentService $payments): array
    {
        // Paystack sends ?reference=&trxref=, Flutterwave ?tx_ref=
        $reference = (string) ($request->query('reference') ?? $request->query('tx_ref') ?? $request->query('trxref') ?? '');
        $payment = Payment::query()->where('reference', $reference)->with('order')->firstOrFail();

        try {
            $payment = $payments->verify($payment);
        } catch (BusinessRuleException $e) {
            report($e);
        }

        $order = $payment->order->fresh();
        $message = match ($payment->status) {
            PaymentStatus::SUCCESS => "Payment received — order {$order->reference} is confirmed.",
            PaymentStatus::PENDING => 'We are still waiting for the payment provider to confirm your payment.',
            default => 'Payment was not completed. You can try again from your order page.',
        };

        return [$payment, $order, $message];
    }
}
