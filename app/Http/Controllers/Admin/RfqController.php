<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RfqStatus;
use App\Http\Controllers\Controller;
use App\Models\Rfq;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Enum;
use Inertia\Inertia;
use Inertia\Response;

class RfqController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('rfqs.manage');

        return Inertia::render('admin/rfqs', [
            'rfqs' => Rfq::query()->with(['items', 'quotations'])
                ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s))
                ->latest()->paginate(20)->withQueryString()
                ->through(fn (Rfq $r) => [
                    'id' => $r->id, 'reference' => $r->reference, 'status' => $r->status->value,
                    'contact_name' => $r->contact_name, 'email' => $r->email, 'phone' => $r->phone, 'company' => $r->company,
                    'needed_by' => $r->needed_by?->toDateString(), 'notes' => $r->notes,
                    'items' => $r->items->map->only(['description', 'quantity', 'specifications']),
                    'created_at' => $r->created_at->diffForHumans(),
                    'quotations' => $r->quotations->map(fn ($q) => ['id' => $q->id, 'reference' => $q->reference, 'status' => $q->status->value, 'total' => $q->total]),
                ]),
            'statuses' => RfqStatus::options(),
            'filters' => $request->only('status'),
        ]);
    }

    public function update(Request $request, Rfq $rfq, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('rfqs.manage');
        $data = $request->validate(['status' => ['required', new Enum(RfqStatus::class)]]);

        $rfq->update($data);
        $audit->logChanges('rfq.status_changed', $rfq);

        return back()->with('success', "RFQ {$rfq->reference} updated.");
    }
}
