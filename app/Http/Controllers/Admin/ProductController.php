<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AvailabilityStatus;
use App\Enums\ComplianceStatus;
use App\Enums\FulfillmentMethod;
use App\Enums\InventoryMovementType;
use App\Enums\InventorySource;
use App\Enums\PublicationStatus;
use App\Enums\RegulatoryClass;
use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\Audit\AuditLogger;
use App\Services\Catalogue\ProductPublisher;
use App\Services\Compliance\ProductApprovalService;
use App\Services\Inventory\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly ProductPublisher $publisher,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('products.view');

        $products = Product::query()
            ->with(['category:id,name', 'brand:id,name'])
            ->when($request->string('q')->toString(), fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$term}%")->orWhere('sku', 'like', "%{$term}%")->orWhere('model', 'like', "%{$term}%")))
            ->when($request->input('status'), fn ($q, $s) => $q->where('publication_status', $s))
            ->when($request->input('availability'), fn ($q, $s) => $q->where('availability', $s))
            ->when($request->input('compliance'), fn ($q, $s) => $q->where('compliance_status', $s))
            ->latest('updated_at')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Product $p) => [
                'id' => $p->id, 'sku' => $p->sku, 'name' => $p->name, 'model' => $p->model,
                'category' => $p->category?->name, 'brand' => $p->brand?->name,
                'price' => $p->price, 'currency' => $p->currency,
                'stock_quantity' => $p->stock_quantity, 'availability' => $p->availability->value,
                'source' => $p->source->value, 'regulatory_class' => $p->regulatory_class->value,
                'compliance_status' => $p->compliance_status->value, 'publication_status' => $p->publication_status->value,
                'updated_at' => $p->updated_at->diffForHumans(),
            ]);

        return Inertia::render('admin/products/index', [
            'products' => $products,
            'filters' => $request->only(['q', 'status', 'availability', 'compliance']),
            'options' => $this->options(),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('products.manage');

        return Inertia::render('admin/products/form', ['product' => null, 'options' => $this->options()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('products.manage');

        $product = new Product($this->validated($request));
        $product->slug = $this->uniqueSlug($product->name);
        $product->forceFill([
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
            // Regulated products start unsubmitted until compliance documents are attached.
            'compliance_status' => $product->regulatory_class->requiresApproval() ? ComplianceStatus::DOCUMENTS_REQUIRED : ComplianceStatus::NOT_REQUIRED,
        ]);
        $product->save();
        $this->syncSpecifications($product, $request->input('specifications', []));

        $this->audit->logChanges('product.created', $product);

        return redirect()->route('admin.products.edit', $product)->with('success', 'Product created as draft.');
    }

    public function edit(Product $product): Response
    {
        $this->authorize('products.view');

        $product->load(['images', 'specifications', 'regulatoryDocuments', 'approvals.reviewer:id,name', 'inventoryMovements' => fn ($q) => $q->with('actor:id,name')->limit(15)]);

        return Inertia::render('admin/products/form', [
            'product' => [
                ...$product->only([
                    'id', 'sku', 'name', 'slug', 'short_description', 'description', 'category_id', 'brand_id', 'model',
                    'supplier_id', 'cost_price', 'price', 'compare_at_price', 'currency', 'stock_quantity', 'reserved_quantity',
                    'low_stock_threshold', 'lead_time_days', 'warranty_months', 'warranty_terms', 'is_featured', 'badge',
                ]),
                'source' => $product->source->value,
                'fulfillment_method' => $product->fulfillment_method->value,
                'availability' => $product->availability->value,
                'regulatory_class' => $product->regulatory_class->value,
                'compliance_status' => $product->compliance_status->value,
                'publication_status' => $product->publication_status->value,
                'margin_percent' => $product->marginPercent(),
                'specifications' => $product->specifications->map->only(['group', 'name', 'value', 'unit']),
                'images' => $product->images->map(fn ($i) => [
                    'id' => $i->id, 'url' => $i->url, 'alt' => $i->alt, 'is_primary' => $i->is_primary,
                    'width' => $i->width, 'height' => $i->height, 'bytes' => $i->bytes,
                ]),
                'documents' => $product->regulatoryDocuments->map(fn ($d) => [
                    'id' => $d->id, 'type' => $d->type, 'title' => $d->title, 'status' => $d->status,
                    'document_number' => $d->document_number, 'expires_at' => $d->expires_at?->toDateString(),
                    'url' => route('admin.documents.show', $d),
                ]),
                'approvals' => $product->approvals->map(fn ($a) => [
                    'id' => $a->id, 'decision' => $a->decision->value, 'reason' => $a->reason,
                    'reviewer' => $a->reviewer->name, 'at' => $a->created_at->toDayDateTimeString(),
                ]),
                'movements' => $product->inventoryMovements->map(fn ($m) => [
                    'id' => $m->id, 'type' => $m->type->value, 'quantity' => $m->quantity, 'balance_after' => $m->balance_after,
                    'reason' => $m->reason, 'actor' => $m->actor?->name, 'at' => $m->created_at->toDayDateTimeString(),
                ]),
                'publication_blockers' => $this->publisher->publicationBlockers($product),
            ],
            'options' => $this->options(),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $this->authorize('products.manage');

        DB::transaction(function () use ($request, $product) {
            $product->fill($this->validated($request, $product));
            $product->updated_by = $request->user()->id;

            // Changing to a regulated class voids any prior clearance.
            if ($product->isDirty('regulatory_class')) {
                $product->compliance_status = $product->regulatory_class->requiresApproval() ? ComplianceStatus::DOCUMENTS_REQUIRED : ComplianceStatus::NOT_REQUIRED;
                if ($product->regulatory_class->requiresApproval()) {
                    $product->publication_status = PublicationStatus::DRAFT;
                }
            }

            $product->save();
            $this->syncSpecifications($product, $request->input('specifications', []));
            $this->audit->logChanges('product.updated', $product);
        });

        return back()->with('success', 'Product saved.');
    }

    public function publish(Request $request, Product $product): RedirectResponse
    {
        $this->authorize('products.publish');
        $this->publisher->publish($product, $request->user());

        return back()->with('success', 'Product published.');
    }

    public function unpublish(Request $request, Product $product): RedirectResponse
    {
        $this->authorize('products.publish');
        $this->publisher->unpublish($product, $request->user());

        return back()->with('success', 'Product unpublished.');
    }

    public function submitForReview(Request $request, Product $product, ProductApprovalService $approvals): RedirectResponse
    {
        $this->authorize('products.manage');
        $approvals->submitForReview($product, $request->user());

        return back()->with('success', 'Submitted to Compliance for review.');
    }

    public function adjustStock(Request $request, Product $product, InventoryService $inventory): RedirectResponse
    {
        $this->authorize('inventory.manage');

        $data = $request->validate([
            'type' => ['required', Rule::in([InventoryMovementType::RECEIPT->value, InventoryMovementType::ADJUSTMENT->value, InventoryMovementType::RETURN->value])],
            'quantity' => ['required', 'integer', 'not_in:0', 'between:-100000,100000'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $inventory->record($product, InventoryMovementType::from($data['type']), (int) $data['quantity'], $data['reason'], $request->user());

        return back()->with('success', 'Stock movement recorded.');
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        $data = $request->validate([
            'sku' => ['required', 'string', 'max:64', Rule::unique('products', 'sku')->ignore($product?->id)],
            'name' => ['required', 'string', 'max:255'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:20000'],
            'category_id' => ['required', 'uuid', 'exists:categories,id'],
            'brand_id' => ['nullable', 'uuid', 'exists:brands,id'],
            'model' => ['nullable', 'string', 'max:120'],
            'source' => ['required', new Enum(InventorySource::class)],
            'supplier_id' => ['nullable', 'required_if:source,THIRD_PARTY_SOURCED', 'uuid', 'exists:suppliers,id'],
            'fulfillment_method' => ['required', new Enum(FulfillmentMethod::class)],
            'cost_price' => ['required', 'decimal:0,2', 'min:0', 'max:999999999999'],
            'price' => ['required', 'decimal:0,2', 'gt:0', 'max:999999999999'],
            'compare_at_price' => ['nullable', 'decimal:0,2', 'gt:price'],
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:100000'],
            'availability' => ['required', new Enum(AvailabilityStatus::class)],
            'lead_time_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'warranty_months' => ['nullable', 'integer', 'min:0', 'max:240'],
            'warranty_terms' => ['nullable', 'string', 'max:5000'],
            'regulatory_class' => ['required', new Enum(RegulatoryClass::class)],
            'is_featured' => ['boolean'],
            'badge' => ['nullable', 'string', 'max:40'],
            'specifications' => ['array', 'max:100'],
            'specifications.*.group' => ['nullable', 'string', 'max:80'],
            'specifications.*.name' => ['required', 'string', 'max:120'],
            'specifications.*.value' => ['required', 'string', 'max:255'],
            'specifications.*.unit' => ['nullable', 'string', 'max:20'],
        ]);

        unset($data['specifications']);
        if (($data['source'] ?? null) === InventorySource::NEMTEK_OWNED->value) {
            $data['supplier_id'] = null;
        }

        return $data;
    }

    private function syncSpecifications(Product $product, array $specs): void
    {
        $product->specifications()->delete();
        foreach (array_values($specs) as $i => $spec) {
            $product->specifications()->create([...array_intersect_key($spec, array_flip(['group', 'name', 'value', 'unit'])), 'sort_order' => $i, 'is_filterable' => true]);
        }
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i = 2;
        while (Product::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }

    private function options(): array
    {
        return [
            'categories' => Category::query()->with('parent:id,name')->orderBy('name')->get(['id', 'name', 'parent_id'])
                ->map(fn ($c) => ['value' => $c->id, 'label' => $c->parent ? "{$c->parent->name} › {$c->name}" : $c->name])
                ->sortBy('label')->values(),
            'brands' => Brand::query()->orderBy('name')->get(['id', 'name'])->map(fn ($b) => ['value' => $b->id, 'label' => $b->name]),
            'suppliers' => Supplier::query()->orderBy('name')->get(['id', 'name'])->map(fn ($s) => ['value' => $s->id, 'label' => $s->name]),
            'sources' => InventorySource::options(),
            'fulfillment' => FulfillmentMethod::options(),
            'availability' => AvailabilityStatus::options(),
            'regulatory' => RegulatoryClass::options(),
            'compliance' => ComplianceStatus::options(),
            'publication' => PublicationStatus::options(),
        ];
    }
}
