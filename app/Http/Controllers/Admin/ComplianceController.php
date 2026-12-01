<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductApproval;
use App\Services\Compliance\ProductApprovalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class ComplianceController extends Controller
{
    public function __construct(private readonly ProductApprovalService $approvals) {}

    public function index(): Response
    {
        $this->authorize('compliance.view');

        return Inertia::render('admin/compliance/index', [
            'queue' => Product::query()->awaitingCompliance()
                ->with(['category:id,name', 'brand:id,name', 'regulatoryDocuments'])
                ->oldest('updated_at')->get()
                ->map(fn (Product $p) => [
                    'id' => $p->id, 'name' => $p->name, 'sku' => $p->sku, 'model' => $p->model,
                    'category' => $p->category?->name, 'brand' => $p->brand?->name,
                    'regulatory_class' => $p->regulatory_class->value,
                    'documents' => $p->regulatoryDocuments->map(fn ($d) => [
                        'id' => $d->id, 'type' => $d->type, 'title' => $d->title, 'status' => $d->status,
                        'document_number' => $d->document_number, 'expires_at' => $d->expires_at?->toDateString(),
                    ]),
                    'waiting' => $p->updated_at->diffForHumans(),
                ]),
            'recent' => ProductApproval::query()->with(['product:id,name,sku', 'reviewer:id,name'])->latest('created_at')->limit(15)->get()
                ->map(fn ($a) => [
                    'id' => $a->id, 'product' => $a->product?->name, 'sku' => $a->product?->sku, 'decision' => $a->decision->value,
                    'reason' => $a->reason, 'reviewer' => $a->reviewer->name, 'at' => $a->created_at->toDayDateTimeString(),
                ]),
            'canReview' => request()->user()->can('compliance.review'),
        ]);
    }

    public function decide(Request $request, Product $product): RedirectResponse
    {
        $this->authorize('compliance.review');

        $data = $request->validate([
            'decision' => ['required', 'in:APPROVED,REJECTED'],
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
            'valid_until' => ['nullable', 'date', 'after:today'],
        ]);

        $data['decision'] === 'APPROVED'
            ? $this->approvals->approve($product, $request->user(), $data['reason'], isset($data['valid_until']) ? Carbon::parse($data['valid_until']) : null)
            : $this->approvals->reject($product, $request->user(), $data['reason']);

        return back()->with('success', "Decision recorded for {$product->name}.");
    }
}
