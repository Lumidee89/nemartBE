<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FulfillmentStatus;
use App\Enums\ProcurementStatus;
use App\Http\Controllers\Controller;
use App\Models\Fulfillment;
use App\Models\ProcurementRecord;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\Procurement\ProcurementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProcurementController extends Controller
{
    public function __construct(private readonly ProcurementService $procurement) {}

    public function index(Request $request): Response
    {
        $this->authorize('procurement.manage');

        return Inertia::render('admin/procurement', [
            'records' => ProcurementRecord::query()->with(['supplier:id,name', 'product:id,name,sku', 'order:id,reference', 'fulfillment:id,reference'])
                ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s))
                ->latest()->paginate(25)->withQueryString()
                ->through(fn (ProcurementRecord $r) => [
                    'id' => $r->id, 'reference' => $r->reference, 'status' => $r->status->value,
                    'supplier' => $r->supplier?->name, 'product' => $r->product?->name, 'description' => $r->description,
                    'quantity' => $r->quantity, 'unit_cost' => $r->unit_cost, 'currency' => $r->currency,
                    'order' => $r->order ? ['id' => $r->order->id, 'reference' => $r->order->reference] : null,
                    'fulfillment' => $r->fulfillment?->reference, 'supplier_reference' => $r->supplier_reference,
                    'expected_at' => $r->expected_at?->toDateString(), 'received_at' => $r->received_at?->toFormattedDateString(),
                ]),
            'filters' => $request->only('status'),
            'statuses' => ProcurementStatus::options(),
            'suppliers' => Supplier::query()->orderBy('name')->get(['id', 'name'])->map(fn ($s) => ['value' => $s->id, 'label' => $s->name]),
            'products' => Product::query()->orderBy('name')->get(['id', 'name', 'sku', 'supplier_id'])->map(fn ($p) => ['value' => $p->id, 'label' => "{$p->name} ({$p->sku})", 'supplier_id' => $p->supplier_id]),
            // Fulfillment tasks waiting on procurement — the queue to work from.
            'pending' => Fulfillment::query()->where('status', FulfillmentStatus::PROCUREMENT_PENDING)->with(['order:id,reference', 'items', 'supplier:id,name'])->oldest()->limit(20)->get()
                ->map(fn (Fulfillment $f) => [
                    'id' => $f->id, 'reference' => $f->reference, 'order' => $f->order->reference, 'order_id' => $f->order_id,
                    'supplier_id' => $f->supplier_id, 'supplier' => $f->supplier?->name,
                    'items' => $f->items->map(fn ($i) => ['product_id' => $i->product_id, 'name' => $i->name, 'quantity' => $i->quantity]),
                ]),
            'prefill' => $request->only(['fulfillment_id']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('procurement.manage');
        $data = $request->validate([
            'supplier_id' => ['required', 'uuid', 'exists:suppliers,id'],
            'product_id' => ['nullable', 'uuid', 'exists:products,id'],
            'fulfillment_id' => ['nullable', 'uuid', 'exists:fulfillments,id'],
            'description' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'unit_cost' => ['required', 'decimal:0,2', 'min:0'],
            'expected_at' => ['nullable', 'date'],
            'supplier_reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $record = $this->procurement->create($data, $request->user());

        return back()->with('success', "Procurement {$record->reference} created.");
    }

    public function transition(Request $request, ProcurementRecord $record): RedirectResponse
    {
        $this->authorize('procurement.manage');
        $data = $request->validate(['action' => ['required', 'in:order,receive,cancel'], 'supplier_reference' => ['nullable', 'string', 'max:120']]);

        match ($data['action']) {
            'order' => $this->procurement->markOrdered($record, $request->user(), $data['supplier_reference'] ?? null),
            'receive' => $this->procurement->receive($record, $request->user()),
            'cancel' => $this->procurement->cancel($record, $request->user()),
        };

        return back()->with('success', "Procurement {$record->reference} updated.");
    }
}
