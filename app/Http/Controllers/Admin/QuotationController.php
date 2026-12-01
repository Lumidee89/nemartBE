<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\Rfq;
use App\Services\Quotations\QuotationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class QuotationController extends Controller
{
    public function __construct(private readonly QuotationService $quotations) {}

    public function create(Request $request, Rfq $rfq): RedirectResponse
    {
        $this->authorize('rfqs.manage');
        $quotation = $this->quotations->draftFromRfq($rfq->load('items'), $request->user());

        return redirect()->route('admin.quotations.edit', $quotation);
    }

    public function edit(Quotation $quotation): Response
    {
        $this->authorize('rfqs.manage');
        $quotation->load(['items', 'rfq.items', 'order:id,reference', 'preparer:id,name']);

        return Inertia::render('admin/quotation', [
            'quotation' => [
                ...$quotation->only(['id', 'reference', 'currency', 'subtotal', 'delivery_fee', 'total', 'notes', 'terms']),
                'status' => $quotation->status->value,
                'valid_until' => $quotation->valid_until?->toDateString(),
                'sent_at' => $quotation->sent_at?->toDayDateTimeString(),
                'order' => $quotation->order?->only(['id', 'reference']),
                'preparer' => $quotation->preparer?->name,
                'items' => $quotation->items->map->only(['product_id', 'description', 'quantity', 'unit_price', 'line_total', 'lead_time_days']),
                'rfq' => [
                    ...$quotation->rfq->only(['id', 'reference', 'contact_name', 'email', 'phone', 'company', 'delivery_location', 'notes']),
                    'needed_by' => $quotation->rfq->needed_by?->toDateString(),
                    'items' => $quotation->rfq->items->map->only(['description', 'quantity', 'specifications']),
                ],
            ],
            'products' => Product::query()->orderBy('name')->get(['id', 'name', 'sku', 'price'])->map(fn ($p) => ['value' => $p->id, 'label' => "{$p->name} ({$p->sku})", 'price' => $p->price]),
        ]);
    }

    public function update(Request $request, Quotation $quotation): RedirectResponse
    {
        $this->authorize('rfqs.manage');
        $data = $request->validate([
            'delivery_fee' => ['required', 'decimal:0,2', 'min:0'],
            'valid_until' => ['required', 'date', 'after_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'terms' => ['nullable', 'string', 'max:5000'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['nullable', 'uuid', 'exists:products,id'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'decimal:0,2', 'min:0'],
            'items.*.lead_time_days' => ['nullable', 'integer', 'min:0', 'max:365'],
        ]);

        $this->quotations->update($quotation, $data, $data['items'], $request->user());

        return back()->with('success', 'Quotation saved.');
    }

    public function send(Request $request, Quotation $quotation): RedirectResponse
    {
        $this->authorize('rfqs.manage');
        $this->quotations->send($quotation, $request->user());

        return back()->with('success', "Quotation {$quotation->reference} sent to the customer.");
    }
}
