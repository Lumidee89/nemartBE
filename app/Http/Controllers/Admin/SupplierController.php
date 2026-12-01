<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\SupplierProduct;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Supplier records and supplier-product sourcing terms (PRD §6.6). */
class SupplierController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): Response
    {
        $this->authorize('suppliers.view');

        return Inertia::render('admin/suppliers/index', [
            'suppliers' => Supplier::query()->withCount(['supplierProducts', 'procurementRecords'])
                ->when($request->string('q')->toString(), fn ($q, $t) => $q->where('name', 'like', "%{$t}%"))
                ->orderBy('name')->paginate(25)->withQueryString()
                ->through(fn (Supplier $s) => [
                    ...$s->only(['id', 'name', 'contact_name', 'email', 'phone', 'is_verified', 'supplier_products_count', 'procurement_records_count']),
                ]),
            'filters' => $request->only('q'),
        ]);
    }

    public function show(Supplier $supplier): Response
    {
        $this->authorize('suppliers.view');
        $supplier->load(['supplierProducts.product:id,name,sku', 'procurementRecords' => fn ($q) => $q->latest()->limit(20)]);

        return Inertia::render('admin/suppliers/show', [
            'supplier' => [
                ...$supplier->only(['id', 'name', 'registration_number', 'contact_name', 'email', 'phone', 'address', 'country', 'is_verified', 'notes']),
                'verified_at' => $supplier->verified_at?->toDayDateTimeString(),
                'products' => $supplier->supplierProducts->map(fn (SupplierProduct $sp) => [
                    'id' => $sp->id, 'product_id' => $sp->product_id, 'product' => $sp->product?->name, 'sku' => $sp->product?->sku,
                    'supplier_sku' => $sp->supplier_sku, 'procurement_cost' => $sp->procurement_cost, 'lead_time_days' => $sp->lead_time_days,
                    'available_quantity' => $sp->available_quantity, 'image_use_authorized' => $sp->image_use_authorized,
                    'spec_use_authorized' => $sp->spec_use_authorized, 'availability_verified_at' => $sp->availability_verified_at?->toDayDateTimeString(),
                    'fulfillment_arrangement' => $sp->fulfillment_arrangement,
                ]),
                'procurement' => $supplier->procurementRecords->map(fn ($r) => [
                    'id' => $r->id, 'reference' => $r->reference, 'description' => $r->description, 'quantity' => $r->quantity,
                    'unit_cost' => $r->unit_cost, 'status' => $r->status->value, 'created_at' => $r->created_at->toFormattedDateString(),
                ]),
            ],
            'productOptions' => Product::query()->orderBy('name')->get(['id', 'name', 'sku'])->map(fn ($p) => ['value' => $p->id, 'label' => "{$p->name} ({$p->sku})"]),
            'canManage' => request()->user()->can('suppliers.manage'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('suppliers.manage');
        $supplier = Supplier::create($this->validated($request));
        $this->applyVerification($supplier, $request->boolean('is_verified'));
        $this->audit->logChanges('supplier.created', $supplier);

        return redirect()->route('admin.suppliers.show', $supplier)->with('success', 'Supplier created.');
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $this->authorize('suppliers.manage');
        $supplier->fill($this->validated($request));
        $this->applyVerification($supplier, $request->boolean('is_verified'));
        $supplier->save();
        $this->audit->logChanges('supplier.updated', $supplier);

        return back()->with('success', 'Supplier saved.');
    }

    public function upsertProduct(Request $request, Supplier $supplier): RedirectResponse
    {
        $this->authorize('suppliers.manage');
        $data = $request->validate([
            'product_id' => ['required', 'uuid', 'exists:products,id'],
            'supplier_sku' => ['nullable', 'string', 'max:120'],
            'procurement_cost' => ['required', 'decimal:0,2', 'min:0'],
            'lead_time_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'available_quantity' => ['nullable', 'integer', 'min:0'],
            'image_use_authorized' => ['boolean'],
            'spec_use_authorized' => ['boolean'],
            'availability_verified' => ['boolean'],
            'fulfillment_arrangement' => ['nullable', 'string', 'max:2000'],
        ]);

        $verified = (bool) ($data['availability_verified'] ?? false);
        unset($data['availability_verified']);
        if ($verified) {
            $data['availability_verified_at'] = now();
            $data['verified_by'] = $request->user()->id;
        }

        $sp = $supplier->supplierProducts()->updateOrCreate(['product_id' => $data['product_id']], $data);
        $this->audit->log('supplier.product_saved', $supplier, new: ['product_id' => $sp->product_id, 'cost' => $sp->procurement_cost]);

        return back()->with('success', 'Sourcing terms saved.');
    }

    public function destroyProduct(Supplier $supplier, SupplierProduct $supplierProduct): RedirectResponse
    {
        $this->authorize('suppliers.manage');
        abort_unless($supplierProduct->supplier_id === $supplier->id, 404);
        $supplierProduct->delete();

        return back()->with('success', 'Sourcing link removed.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'registration_number' => ['nullable', 'string', 'max:60'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'address' => ['nullable', 'string', 'max:1000'],
            'country' => ['nullable', 'string', 'size:2'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'is_verified' => ['boolean'],
        ]);
    }

    private function applyVerification(Supplier $supplier, bool $verified): void
    {
        $supplier->is_verified = $verified;
        $supplier->verified_at = $verified ? ($supplier->verified_at ?? now()) : null;
        $supplier->save();
    }
}
