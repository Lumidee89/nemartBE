<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\Orders\OrderCancellationService;
use App\Services\Payments\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('storefront/orders', [
            'orders' => OrderResource::collection($request->user()->orders()->with('items')->latest()->paginate(10)),
        ]);
    }

    public function show(Request $request, Order $order): Response
    {
        $this->owns($request, $order);
        $order->load(['items.product.primaryImage', 'items.product.category', 'fulfillments', 'history']);

        return Inertia::render('storefront/order', ['order' => new OrderResource($order)]);
    }

    public function pay(Request $request, Order $order, PaymentService $payments): SymfonyResponse
    {
        $this->owns($request, $order);

        return Inertia::location($payments->initiate($order, route('checkout.callback'))->authorization_url);
    }

    public function cancel(Request $request, Order $order, OrderCancellationService $cancellations): RedirectResponse
    {
        $this->owns($request, $order);
        abort_unless($order->canBeCancelledByCustomer(), 422, 'This order can no longer be cancelled online. Please contact support.');

        $cancellations->cancel($order, $request->user(), 'Cancelled by customer');

        return back()->with('success', "Order {$order->reference} cancelled.");
    }

    private function owns(Request $request, Order $order): void
    {
        abort_unless($order->user_id === $request->user()->id, 404);
    }
}
