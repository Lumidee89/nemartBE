<?php

namespace Tests\Feature\Media;

use App\Models\Banner;
use App\Models\Category;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BannerTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessControlSeeder::class);
        Storage::fake('media');
        $this->staff = User::factory()->staff('inventory_manager')->create();
    }

    public function test_staff_create_a_slide_with_an_image_and_category_link(): void
    {
        $category = Category::factory()->create(['slug' => 'drones', 'is_active' => true]);

        $this->actingAs($this->staff)->post(route('admin.banners.store'), [
            'title' => 'Drones for every site',
            'subtitle' => 'Survey and inspect from the sky',
            'cta_label' => 'Explore',
            'link_type' => 'category',
            'link_value' => $category->slug,
            'theme' => 'dark',
            'is_active' => '1',
            'image' => UploadedFile::fake()->image('hero.jpg', 2400, 1200),
        ])->assertSessionHasNoErrors();

        $banner = Banner::sole();
        Storage::disk('media')->assertExists($banner->image_path);
        $this->assertStringStartsWith('banners/', $banner->image_path);

        $this->getJson('/api/v1/banners')->assertOk()
            ->assertJsonPath('0.title', 'Drones for every site')
            ->assertJsonPath('0.link', ['type' => 'category', 'value' => 'drones'])
            ->assertJsonPath('0.image_url', url('media/'.$banner->image_path));
    }

    public function test_api_only_returns_live_slides_in_order(): void
    {
        Banner::factory()->create(['title' => 'Second', 'sort_order' => 2]);
        Banner::factory()->create(['title' => 'First', 'sort_order' => 1]);
        Banner::factory()->create(['title' => 'Off', 'is_active' => false]);
        Banner::factory()->create(['title' => 'Future', 'starts_at' => now()->addDay()]);
        Banner::factory()->create(['title' => 'Past', 'ends_at' => now()->subMinute()]);

        $this->getJson('/api/v1/banners')->assertOk()->assertJsonCount(2)
            ->assertJsonPath('0.title', 'First')->assertJsonPath('1.title', 'Second');
    }

    public function test_link_targets_are_validated(): void
    {
        $base = ['title' => 'x', 'theme' => 'dark', 'is_active' => '1'];

        $this->actingAs($this->staff)->post(route('admin.banners.store'), [...$base, 'link_type' => 'category', 'link_value' => 'missing'])
            ->assertSessionHasErrors('link_value');
        $this->actingAs($this->staff)->post(route('admin.banners.store'), [...$base, 'link_type' => 'url', 'link_value' => 'javascript:alert(1)'])
            ->assertSessionHasErrors('link_value');
        $this->actingAs($this->staff)->post(route('admin.banners.store'), [...$base, 'link_type' => 'url', 'link_value' => 'http://insecure.example'])
            ->assertSessionHasErrors('link_value');

        $this->assertSame(0, Banner::count());
    }

    public function test_replacing_and_deleting_cleans_up_image_files(): void
    {
        $this->actingAs($this->staff)->post(route('admin.banners.store'), [
            'title' => 'Hero', 'link_type' => 'none', 'theme' => 'dark', 'image' => UploadedFile::fake()->image('a.jpg', 1200, 600),
        ])->assertSessionHasNoErrors();
        $banner = Banner::sole();
        $first = $banner->image_path;

        $this->actingAs($this->staff)->post(route('admin.banners.update', $banner), [
            '_method' => 'put', 'title' => 'Hero', 'link_type' => 'none', 'theme' => 'brand', 'image' => UploadedFile::fake()->image('b.jpg', 1200, 600),
        ])->assertSessionHasNoErrors();
        Storage::disk('media')->assertMissing($first);
        $second = $banner->fresh()->image_path;
        Storage::disk('media')->assertExists($second);

        $this->actingAs($this->staff)->delete(route('admin.banners.destroy', $banner))->assertSessionHasNoErrors();
        Storage::disk('media')->assertMissing($second);
        $this->assertSame(0, Banner::count());
    }

    public function test_staff_without_permission_cannot_manage_slides(): void
    {
        $support = User::factory()->staff('customer_support')->create();

        $this->actingAs($support)->get(route('admin.banners.index'))->assertForbidden();
        $this->actingAs($support)->post(route('admin.banners.store'), ['title' => 'x', 'link_type' => 'none', 'theme' => 'dark'])->assertForbidden();
    }
}
