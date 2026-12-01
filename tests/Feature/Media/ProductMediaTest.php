<?php

namespace Tests\Feature\Media;

use App\Models\Product;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductMediaTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessControlSeeder::class);
        Storage::fake('media');
        Storage::fake('local');
        $this->staff = User::factory()->staff('inventory_manager')->create();
    }

    public function test_upload_re_encodes_and_stores_on_media_disk(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->staff)->post(route('admin.products.images.store', $product), [
            'images' => [UploadedFile::fake()->image('photo.jpg', 2400, 1800), UploadedFile::fake()->image('side.png', 600, 600)],
        ])->assertSessionHasNoErrors();

        $images = $product->images()->get();
        $this->assertCount(2, $images);
        $this->assertTrue($images->first()->is_primary);
        $this->assertLessThanOrEqual(1600, $images->max('width'), 'resized to max edge');
        foreach ($images as $image) {
            Storage::disk('media')->assertExists($image->path);
            $this->assertStringStartsWith("products/{$product->id}/", $image->path);
            $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}\.(webp|jpg|png)$/', basename($image->path), 'random filename, never user input');
        }
        $this->assertSame(url('media/'.$images->first()->path), $images->first()->url);
    }

    public function test_disguised_script_is_rejected(): void
    {
        $product = Product::factory()->create();
        $evil = UploadedFile::fake()->createWithContent('shell.php.jpg', "<?php system(\$_GET['c']); ?>");

        $this->actingAs($this->staff)->post(route('admin.products.images.store', $product), ['images' => [$evil]])
            ->assertSessionHasErrors('images.0');

        $this->assertSame(0, $product->images()->count());
        $this->assertSame([], Storage::disk('media')->allFiles());
    }

    public function test_svg_and_oversized_files_are_rejected(): void
    {
        $product = Product::factory()->create();
        $svg = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $big = UploadedFile::fake()->image('big.jpg', 1000, 1000)->size(6000);

        $this->actingAs($this->staff)->post(route('admin.products.images.store', $product), ['images' => [$svg, $big]])
            ->assertSessionHasErrors(['images.0', 'images.1']);
    }

    public function test_primary_swap_and_delete_removes_file(): void
    {
        $product = Product::factory()->create();
        $this->actingAs($this->staff)->post(route('admin.products.images.store', $product), [
            'images' => [UploadedFile::fake()->image('a.jpg', 400, 400), UploadedFile::fake()->image('b.jpg', 400, 400)],
        ]);
        [$a, $b] = $product->images()->orderBy('sort_order')->get()->all();

        $this->actingAs($this->staff)->post(route('admin.products.images.primary', [$product, $b]));
        $this->assertTrue($b->fresh()->is_primary);
        $this->assertFalse($a->fresh()->is_primary);

        $this->actingAs($this->staff)->delete(route('admin.products.images.destroy', [$product, $b]));
        Storage::disk('media')->assertMissing($b->path);
        $this->assertTrue($a->fresh()->is_primary, 'next image promoted to primary');
    }

    public function test_storefront_and_api_expose_uploaded_image(): void
    {
        $product = Product::factory()->create();
        $this->actingAs($this->staff)->post(route('admin.products.images.store', $product), ['images' => [UploadedFile::fake()->image('a.jpg', 400, 400)]]);

        $this->getJson("/api/v1/products/{$product->slug}")
            ->assertJsonPath('image', url('media/'.$product->images()->first()->path))
            ->assertJsonCount(1, 'images');
    }

    public function test_image_urls_follow_the_address_the_site_was_opened_with(): void
    {
        // e.g. APP_URL says http://localhost but the server runs on another port,
        // or the Android emulator reaches it as 10.0.2.2.
        config(['app.url' => 'http://localhost']);
        $product = Product::factory()->create();
        $this->actingAs($this->staff)->post(route('admin.products.images.store', $product), ['images' => [UploadedFile::fake()->image('a.jpg', 400, 400)]]);
        $path = $product->images()->first()->path;

        $this->getJson("http://10.0.2.2:8001/api/v1/products/{$product->slug}")
            ->assertJsonPath('image', "http://10.0.2.2:8001/media/{$path}");
    }

    public function test_media_disk_lives_in_public_folder_without_symlink(): void
    {
        $this->assertSame(public_path('media'), config('filesystems.disks.media.root'));
        $this->assertStringEndsWith('/media', config('filesystems.disks.media.url'));
        $this->assertFileExists(public_path('media/.htaccess'));
        $this->assertStringContainsString('php_flag engine off', file_get_contents(public_path('media/.htaccess')));
        $this->assertFalse(is_link(public_path('media')));
    }

    public function test_customers_cannot_upload(): void
    {
        $product = Product::factory()->create();
        $this->actingAs(User::factory()->create())
            ->post(route('admin.products.images.store', $product), ['images' => [UploadedFile::fake()->image('a.jpg', 400, 400)]])
            ->assertForbidden();
    }

    public function test_compliance_documents_are_private_and_permissioned(): void
    {
        $product = Product::factory()->regulated()->create();

        $this->actingAs($this->staff)->post(route('admin.products.documents.store', $product), [
            'type' => 'END_USER_CERTIFICATE', 'title' => 'EUC 2026-17',
            'file' => UploadedFile::fake()->create('euc.pdf', 200, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $doc = $product->regulatoryDocuments()->first();
        Storage::disk('local')->assertExists($doc->file_path);
        Storage::disk('media')->assertMissing($doc->file_path);

        $this->actingAs(User::factory()->staff('finance_manager')->create())->get(route('admin.documents.show', $doc))->assertForbidden();
        $this->actingAs(User::factory()->staff('compliance_manager')->create())->get(route('admin.documents.show', $doc))->assertOk();
    }
}
