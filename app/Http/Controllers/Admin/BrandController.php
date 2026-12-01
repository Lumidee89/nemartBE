<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BrandController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(): Response
    {
        $this->authorize('brands.manage');

        return Inertia::render('admin/brands', [
            'brands' => Brand::query()->withCount('products')->orderBy('name')->get(['id', 'name', 'slug', 'website', 'is_active']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('brands.manage');
        $data = $this->validated($request);
        $brand = Brand::create([...$data, 'slug' => $this->slug($data['name'])]);
        $this->audit->logChanges('brand.created', $brand);

        return back()->with('success', "Brand “{$brand->name}” created.");
    }

    public function update(Request $request, Brand $brand): RedirectResponse
    {
        $this->authorize('brands.manage');
        $brand->update($this->validated($request, $brand));
        $this->audit->logChanges('brand.updated', $brand);

        return back()->with('success', 'Brand saved.');
    }

    public function destroy(Brand $brand): RedirectResponse
    {
        $this->authorize('brands.manage');
        if ($brand->products()->exists()) {
            return back()->with('error', 'This brand has products — deactivate it instead.');
        }
        $brand->delete();
        $this->audit->log('brand.deleted', null, old: $brand->only(['id', 'name']));

        return back()->with('success', 'Brand deleted.');
    }

    private function validated(Request $request, ?Brand $brand = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('brands', 'name')->ignore($brand?->id)],
            'website' => ['nullable', 'url:https,http', 'max:255'],
            'is_active' => ['boolean'],
        ]);
    }

    private function slug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        for ($i = 2; Brand::query()->where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
