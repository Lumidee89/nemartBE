<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RegulatoryClass;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(): Response
    {
        $this->authorize('categories.manage');

        return Inertia::render('admin/categories', [
            'categories' => Category::query()->roots()->orderBy('sort_order')
                ->with(['children' => fn ($q) => $q->withCount('products')])->withCount('products')->get()
                ->map(fn (Category $c) => [
                    ...$c->only(['id', 'name', 'slug', 'description', 'icon', 'sort_order', 'is_active', 'products_count']),
                    'regulatory_class' => $c->regulatory_class->value,
                    'children' => $c->children->map(fn ($s) => [...$s->only(['id', 'name', 'slug', 'sort_order', 'is_active', 'products_count', 'parent_id']), 'regulatory_class' => $s->regulatory_class->value]),
                ]),
            'regulatory' => RegulatoryClass::options(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('categories.manage');
        $data = $this->validated($request);
        $data['slug'] = $this->slug($data['name'], $data['parent_id'] ?? null);

        $category = Category::create($data);
        $this->audit->logChanges('category.created', $category);
        Cache::forget('nav.categories');

        return back()->with('success', "Category “{$category->name}” created.");
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $this->authorize('categories.manage');
        $category->update($this->validated($request, $category));
        $this->audit->logChanges('category.updated', $category);
        Cache::forget('nav.categories');

        return back()->with('success', 'Category saved.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $this->authorize('categories.manage');

        if ($category->products()->exists() || $category->children()->exists()) {
            return back()->with('error', 'Move its products and subcategories first, or deactivate it instead.');
        }

        $category->delete();
        $this->audit->log('category.deleted', null, old: $category->only(['id', 'name']));
        Cache::forget('nav.categories');

        return back()->with('success', 'Category deleted.');
    }

    private function validated(Request $request, ?Category $category = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'parent_id' => ['nullable', 'uuid', Rule::exists('categories', 'id')->whereNull('parent_id'), Rule::notIn([$category?->id])],
            'description' => ['nullable', 'string', 'max:1000'],
            'icon' => ['nullable', 'string', 'max:40'],
            'regulatory_class' => ['required', new Enum(RegulatoryClass::class)],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['boolean'],
        ]);
    }

    private function slug(string $name, ?string $parentId): string
    {
        $base = Str::slug(($parentId ? Category::find($parentId)?->slug.'-' : '').$name);
        $slug = $base;
        for ($i = 2; Category::query()->where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
