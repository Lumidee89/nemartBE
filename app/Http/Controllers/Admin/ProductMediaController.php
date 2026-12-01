<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\Audit\AuditLogger;
use App\Services\Media\ImageProcessor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Product image management. Files live in public/media (no symlink needed).
 */
class ProductMediaController extends Controller
{
    public const MAX_IMAGES = 12;

    public function __construct(
        private readonly ImageProcessor $images,
        private readonly AuditLogger $audit,
    ) {}

    public function store(Request $request, Product $product): RedirectResponse
    {
        $this->authorize('products.manage');

        $request->validate([
            'images' => ['required', 'array', 'min:1', 'max:'.self::MAX_IMAGES],
            // `image` + `mimes` check content and extension; `dimensions` rejects tiny/huge files.
            'images.*' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:min_width=200,min_height=200,max_width=8000,max_height=8000'],
            'alt' => ['nullable', 'string', 'max:255'],
        ], [
            'images.*.max' => 'Each image must be 5 MB or smaller.',
            'images.*.dimensions' => 'Images must be between 200px and 8000px on each side.',
        ]);

        $existing = $product->images()->count();
        if ($existing + count($request->file('images')) > self::MAX_IMAGES) {
            throw new BusinessRuleException('A product can have at most '.self::MAX_IMAGES.' images.');
        }

        $stored = [];
        try {
            foreach ($request->file('images') as $i => $file) {
                $meta = $this->images->storeProductImage($file, "products/{$product->id}");
                $stored[] = $meta['path'];

                $product->images()->create([
                    'path' => $meta['path'],
                    'type' => 'image',
                    'alt' => $request->input('alt') ?: $product->name,
                    'width' => $meta['width'],
                    'height' => $meta['height'],
                    'bytes' => $meta['bytes'],
                    'sort_order' => $existing + $i,
                    'is_primary' => $existing === 0 && $i === 0,
                    'uploaded_by' => $request->user()->id,
                ]);
            }
        } catch (\Throwable $e) {
            // Don't leave orphaned files behind if a later image fails.
            foreach ($stored as $path) {
                $this->images->delete($path);
            }
            throw $e;
        }

        $this->audit->log('product.images_uploaded', $product, new: ['count' => count($stored)]);

        return back()->with('success', count($stored).' image(s) uploaded.');
    }

    public function makePrimary(Product $product, ProductImage $image): RedirectResponse
    {
        $this->authorize('products.manage');
        abort_unless($image->product_id === $product->id, 404);

        DB::transaction(function () use ($product, $image) {
            $product->images()->update(['is_primary' => false]);
            $image->update(['is_primary' => true]);
        });

        $this->audit->log('product.image_primary', $product, new: ['image_id' => $image->id]);

        return back()->with('success', 'Primary image updated.');
    }

    public function reorder(Request $request, Product $product): RedirectResponse
    {
        $this->authorize('products.manage');
        $data = $request->validate(['order' => ['required', 'array'], 'order.*' => ['uuid']]);

        DB::transaction(function () use ($product, $data) {
            foreach (array_values($data['order']) as $position => $id) {
                $product->images()->whereKey($id)->update(['sort_order' => $position]);
            }
        });

        return back();
    }

    public function destroy(Product $product, ProductImage $image): RedirectResponse
    {
        $this->authorize('products.manage');
        abort_unless($image->product_id === $product->id, 404);

        DB::transaction(function () use ($product, $image) {
            $wasPrimary = $image->is_primary;
            $image->delete();

            if ($wasPrimary) {
                $product->images()->orderBy('sort_order')->first()?->update(['is_primary' => true]);
            }
        });

        $this->images->delete($image->path);
        $this->audit->log('product.image_deleted', $product, old: ['path' => $image->path]);

        return back()->with('success', 'Image removed.');
    }
}
