<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PromotionType;
use App\Http\Controllers\Controller;
use App\Models\Promotion;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Inertia\Inertia;
use Inertia\Response;

class PromotionController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(): Response
    {
        $this->authorize('promotions.manage');

        return Inertia::render('admin/promotions', [
            'promotions' => Promotion::query()->latest()->get()->map(fn (Promotion $p) => [
                ...$p->only(['id', 'code', 'name', 'value', 'min_subtotal', 'max_discount', 'usage_limit', 'per_user_limit', 'used_count', 'is_active']),
                'type' => $p->type->value,
                'starts_at' => $p->starts_at?->format('Y-m-d\TH:i'),
                'ends_at' => $p->ends_at?->format('Y-m-d\TH:i'),
                'live' => $p->is_active && (! $p->starts_at || $p->starts_at->isPast()) && (! $p->ends_at || $p->ends_at->isFuture()) && ($p->usage_limit === null || $p->used_count < $p->usage_limit),
            ]),
            'types' => PromotionType::options(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('promotions.manage');
        $promotion = Promotion::create([...$this->validated($request), 'created_by' => $request->user()->id]);
        $this->audit->logChanges('promotion.created', $promotion);

        return back()->with('success', "Promotion {$promotion->code} created.");
    }

    public function update(Request $request, Promotion $promotion): RedirectResponse
    {
        $this->authorize('promotions.manage');
        $promotion->update($this->validated($request, $promotion));
        $this->audit->logChanges('promotion.updated', $promotion);

        return back()->with('success', 'Promotion saved.');
    }

    private function validated(Request $request, ?Promotion $promotion = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9_-]+$/', Rule::unique('promotions', 'code')->ignore($promotion?->id)],
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', new Enum(PromotionType::class)],
            'value' => ['required', 'decimal:0,2', 'gt:0', Rule::when($request->input('type') === 'PERCENT', ['max:100'])],
            'min_subtotal' => ['nullable', 'decimal:0,2', 'min:0'],
            'max_discount' => ['nullable', 'decimal:0,2', 'gt:0'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'per_user_limit' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['boolean'],
        ]);
        $data['code'] = strtoupper($data['code']);

        return $data;
    }
}
