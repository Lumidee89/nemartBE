<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Services\Audit\AuditLogger;
use App\Services\Media\ImageProcessor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Home-screen slides for the mobile app. Images are stored in public/media
 * (no symlink) and re-encoded like product images.
 */
class BannerController extends Controller
{
    public function __construct(
        private readonly ImageProcessor $images,
        private readonly AuditLogger $audit,
    ) {}

    public function index(): Response
    {
        $this->authorize('banners.manage');

        $live = Banner::query()->live()->pluck('id')->all();

        return Inertia::render('admin/banners', [
            'banners' => Banner::query()->orderBy('sort_order')->orderBy('created_at')->get()->map(fn (Banner $b) => [
                ...$b->only(['id', 'title', 'subtitle', 'cta_label', 'link_type', 'link_value', 'theme', 'sort_order', 'is_active']),
                'starts_at' => $b->starts_at?->format('Y-m-d\TH:i'),
                'ends_at' => $b->ends_at?->format('Y-m-d\TH:i'),
                'image_url' => $b->image_url,
                'is_live' => in_array($b->id, $live, true),
            ]),
            'categories' => Category::query()->active()->orderBy('name')->get(['name as label', 'slug as value']),
            'products' => Product::query()->visible()->orderBy('name')->limit(500)->get(['name as label', 'slug as value']),
            'maxActive' => Banner::MAX_ACTIVE,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('banners.manage');
        $data = $this->validated($request);
        $data['image_path'] = $request->hasFile('image') ? $this->storeImage($request) : null;
        $data['sort_order'] ??= (int) Banner::query()->max('sort_order') + 1;

        $banner = Banner::create([...$data, 'created_by' => $request->user()->id]);
        $this->audit->logChanges('banner.created', $banner);

        return back()->with('success', 'Slide created.');
    }

    public function update(Request $request, Banner $banner): RedirectResponse
    {
        $this->authorize('banners.manage');
        $data = $this->validated($request);
        $old = $banner->image_path;

        if ($request->hasFile('image')) {
            $data['image_path'] = $this->storeImage($request);
        } elseif ($request->boolean('remove_image')) {
            $data['image_path'] = null;
        }

        $banner->update($data);
        if ($old && $old !== $banner->image_path) {
            $this->images->delete($old);
        }
        $this->audit->logChanges('banner.updated', $banner);

        return back()->with('success', 'Slide saved.');
    }

    public function destroy(Banner $banner): RedirectResponse
    {
        $this->authorize('banners.manage');
        $banner->delete();
        if ($banner->image_path) {
            $this->images->delete($banner->image_path);
        }
        $this->audit->log('banner.deleted', null, old: $banner->only(['id', 'title']));

        return back()->with('success', 'Slide deleted.');
    }

    private function storeImage(Request $request): string
    {
        return $this->images->storeProductImage($request->file('image'), 'banners')['path'];
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:80'],
            'subtitle' => ['nullable', 'string', 'max:160'],
            'cta_label' => ['nullable', 'string', 'max:30'],
            'link_type' => ['required', Rule::in(Banner::LINK_TYPES)],
            'link_value' => ['nullable', 'string', 'max:255', 'required_unless:link_type,none'],
            'theme' => ['required', Rule::in(Banner::THEMES)],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'is_active' => ['boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            // Wide images read best; the app shows them at roughly 2:1.
            'image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:min_width=600,min_height=300,max_width=8000,max_height=8000'],
            'remove_image' => ['boolean'],
        ], [
            'image.dimensions' => 'Slide images must be at least 600×300px (a wide image around 1200×600 works best).',
            'link_value.required_unless' => 'Choose where the slide should link to.',
        ]);

        validator($data)->after(function (Validator $v) use ($data) {
            $value = $data['link_value'] ?? null;
            $ok = match ($data['link_type']) {
                'category' => Category::query()->active()->where('slug', $value)->exists(),
                'product' => Product::query()->visible()->where('slug', $value)->exists(),
                'url' => is_string($value) && preg_match('#^https://#i', $value) && filter_var($value, FILTER_VALIDATE_URL),
                default => true,
            };
            if (! $ok) {
                $v->errors()->add('link_value', $data['link_type'] === 'url' ? 'Enter a full https:// link.' : 'That '.$data['link_type'].' is not available on the storefront.');
            }
        })->validate();

        if ($data['link_type'] === 'none') {
            $data['link_value'] = null;
        }
        unset($data['image'], $data['remove_image']);

        return $data;
    }
}
