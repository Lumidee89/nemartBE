<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Orders\OrderCancellationService;
use App\Services\Payments\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OrderController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return OrderResource::collection($request->user()->orders()->with('items')->latest()->paginate(15));
    }

    public function show(Request $request, Order $order): OrderResource
    {
        $this->owns($request, $order);

        return new OrderResource($order->load(['items.product.primaryImage', 'items.product.category', 'fulfillments', 'history']));
    }

    public function pay(Request $request, Order $order, PaymentService $payments): JsonResponse
    {
        $this->owns($request, $order);
        $payment = $payments->initiate($order, route('checkout.app-callback'));

        return response()->json(['reference' => $payment->reference, 'authorization_url' => $payment->authorization_url, 'provider' => $payment->provider]);
    }

    public function cancel(Request $request, Order $order, OrderCancellationService $cancellations): OrderResource
    {
        $this->owns($request, $order);
        abort_unless($order->canBeCancelledByCustomer(), 422, 'This order can no longer be cancelled online.');

        return new OrderResource($cancellations->cancel($order, $request->user(), 'Cancelled by customer')->load('items'));
    }

    /** GET /api/v1/payments/{reference}/verify — app polls this after the hosted checkout. */
    public function verifyPayment(Request $request, string $reference, PaymentService $payments): JsonResponse
    {
        $payment = Payment::query()->where('reference', $reference)->with('order')->firstOrFail();
        $this->owns($request, $payment->order);

        $payment = $payments->verify($payment);

        return response()->json([
            'reference' => $payment->reference,
            'status' => $payment->status->value,
            'order' => new OrderResource($payment->order->fresh()->load('items')),
        ]);
    }

    private function owns(Request $request, Order $order): void
    {
        abort_unless($order->user_id === $request->user()->id, 404);
    }
}
