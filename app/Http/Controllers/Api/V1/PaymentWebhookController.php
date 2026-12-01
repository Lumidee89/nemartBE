<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Payments\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** POST /api/v1/webhooks/{paystack|flutterwave} — signature-verified, idempotent. */
class PaymentWebhookController extends Controller
{
    public function __invoke(Request $request, string $provider, PaymentService $payments): JsonResponse
    {
        abort_unless(in_array($provider, ['paystack', 'flutterwave'], true), 404);

        $result = $payments->handleWebhook($provider, $request);

        return response()->json(['message' => $result['message']], $result['status']);
    }
}
