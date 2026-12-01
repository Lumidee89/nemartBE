<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FulfillmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Fulfillment;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\Orders\FulfillmentService;
use App\Services\Orders\OrderCancellationService;
use App\Services\Payments\PaymentService;
use App\Services\Payments\RefundService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Enum;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('orders.view');

        $orders = Order::query()->with('user:id,name,email')->withCount('items')
            ->when($request->string('q')->toString(), fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('reference', 'like', "%{$term}%")->orWhere('contact_email', 'like', "%{$term}%")))
            ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->input('payment_status'), fn ($q, $s) => $q->where('payment_status', $s))
            ->latest()->paginate(20)->withQueryString()
            ->through(fn (Order $o) => [
                'id' => $o->id, 'reference' => $o->reference, 'customer' => $o->user->name, 'email' => $o->contact_email,
                'status' => $o->status->value, 'payment_status' => $o->payment_status->value,
                'total' => $o->total, 'currency' => $o->currency, 'items_count' => $o->items_count,
                'requires_compliance_check' => $o->requires_compliance_check,
                'placed' => $o->created_at->diffForHumans(),
            ]);

        return Inertia::render('admin/orders/index', [
            'orders' => $orders,
            'filters' => $request->only(['q', 'status', 'payment_status']),
            'statuses' => OrderStatus::options(),
            'paymentStatuses' => PaymentStatus::options(),
        ]);
    }

    public function show(Order $order, RefundService $refunds): Response
    {
        $this->authorize('orders.view');

        $order->load(['user:id,name,email,phone', 'items.fulfillment', 'fulfillments.supplier:id,name', 'fulfillments.items', 'fulfillments.assignee:id,name',
            'payments', 'refunds.requester:id,name', 'history.actor:id,name']);

        return Inertia::render('admin/orders/show', [
            'order' => [
                'id' => $order->id, 'reference' => $order->reference,
                'status' => $order->status->value, 'payment_status' => $order->payment_status->value,
                'currency' => $order->currency, 'subtotal' => $order->subtotal, 'delivery_fee' => $order->delivery_fee,
                'total' => $order->total, 'refunded_total' => $order->refunded_total,
                'refundable' => Money::fromMinor($refunds->refundableMinor($order)),
                'requires_compliance_check' => $order->requires_compliance_check,
                'shipping_address' => $order->shipping_address, 'contact_email' => $order->contact_email, 'contact_phone' => $order->contact_phone,
                'customer_notes' => $order->customer_notes, 'customer' => $order->user->only(['id', 'name', 'email', 'phone']),
                'placed_at' => $order->created_at->toDayDateTimeString(),
                'reserved_until' => $order->reserved_until?->toDayDateTimeString(),
                'can_cancel' => $order->status->canTransitionTo(OrderStatus::CANCELLED),
                'items' => $order->items->map(fn ($i) => [
                    'id' => $i->id, 'sku' => $i->sku, 'name' => $i->name, 'quantity' => $i->quantity,
                    'unit_price' => $i->unit_price, 'line_total' => $i->line_total, 'source' => $i->source->value,
                    'regulatory_class' => $i->regulatory_class, 'fulfillment' => $i->fulfillment?->reference,
                ]),
                'fulfillments' => $order->fulfillments->map(fn (Fulfillment $f) => [
                    'id' => $f->id, 'reference' => $f->reference, 'status' => $f->status->value, 'source' => $f->source->value,
                    'supplier' => $f->supplier?->name, 'carrier' => $f->carrier, 'tracking_number' => $f->tracking_number,
                    'notes' => $f->notes, 'assigned_to' => $f->assigned_to, 'assignee' => $f->assignee?->name,
                    'shipped_at' => $f->shipped_at?->toDayDateTimeString(), 'delivered_at' => $f->delivered_at?->toDayDateTimeString(),
                    'next' => array_map(fn ($s) => $s->value, $f->status->allowedTransitions()),
                    'items' => $f->items->map(fn ($i) => "{$i->quantity}× {$i->name}"),
                ]),
                'payments' => $order->payments->map(fn (Payment $p) => [
                    'id' => $p->id, 'reference' => $p->reference, 'provider' => $p->provider, 'status' => $p->status->value,
                    'amount' => $p->amount, 'channel' => $p->channel, 'gateway_reference' => $p->gateway_reference,
                    'failure_reason' => $p->failure_reason, 'is_duplicate' => $p->is_duplicate, 'created_at' => $p->created_at->toDayDateTimeString(),
                    'verified_at' => $p->verified_at?->toDayDateTimeString(),
                ]),
                'refunds' => $order->refunds->map(fn ($r) => [
                    'id' => $r->id, 'amount' => $r->amount, 'reason' => $r->reason, 'status' => $r->status->value,
                    'by' => $r->requester?->name ?? 'Automatic', 'is_automatic' => $r->is_automatic, 'at' => $r->created_at->toDayDateTimeString(),
                ]),
                'history' => $order->history->map(fn ($h) => [
                    'id' => $h->id, 'from' => $h->from_status, 'to' => $h->to_status, 'source' => $h->source,
                    'actor' => $h->actor?->name, 'note' => $h->note, 'at' => $h->created_at->toDayDateTimeString(),
                ]),
            ],
            'staff' => User::query()->where('is_staff', true)->where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function updateFulfillment(Request $request, Fulfillment $fulfillment, FulfillmentService $service): RedirectResponse
    {
        $this->authorize('orders.manage');

        $data = $request->validate([
            'status' => ['nullable', new Enum(FulfillmentStatus::class)],
            'carrier' => ['nullable', 'string', 'max:120'],
            'tracking_number' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'assigned_to' => ['nullable', 'uuid', 'exists:users,id'],
            'compliance_confirmed' => ['boolean'],
        ]);

        $service->update($fulfillment, array_filter($data, fn ($v) => $v !== null), $request->user());

        return back()->with('success', "Fulfillment {$fulfillment->reference} updated.");
    }

    public function cancel(Request $request, Order $order, OrderCancellationService $cancellations): RedirectResponse
    {
        $this->authorize('orders.manage');
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);

        $cancellations->cancel($order, $request->user(), $data['reason']);

        $paid = in_array($order->fresh()->payment_status, [PaymentStatus::SUCCESS, PaymentStatus::PARTIALLY_REFUNDED], true);

        return back()->with('success', "Order {$order->reference} cancelled.".($paid ? ' Payment was captured — Finance must issue a refund.' : ''));
    }

    public function refund(Request $request, Order $order, RefundService $refunds): RedirectResponse
    {
        $this->authorize('refunds.manage');
        $data = $request->validate([
            'amount' => ['required', 'decimal:0,2', 'gt:0'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $refunds->refund($order, (string) $data['amount'], $data['reason'], $request->user());

        return back()->with('success', 'Refund processed.');
    }

    public function reverify(Payment $payment, PaymentService $payments): RedirectResponse
    {
        $this->authorize('payments.view');
        $payment = $payments->verify($payment);

        return back()->with('success', "Payment {$payment->reference} is {$payment->status->label()}.");
    }
}
