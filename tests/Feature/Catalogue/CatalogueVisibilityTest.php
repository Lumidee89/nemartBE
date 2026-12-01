<?php

namespace Tests\Feature\Catalogue;

use App\Enums\ComplianceStatus;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogueVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_lists_only_visible_products(): void
    {
        $visible = Product::factory()->create(['name' => 'Visible Camera']);
        Product::factory()->draft()->create(['name' => 'Draft Camera']);
        Product::factory()->regulated(ComplianceStatus::PENDING_REVIEW)->create(['name' => 'Pending Vest']);

        $this->getJson('/api/v1/products')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $visible->id)
            ->assertJsonMissingPath('data.0.cost_price');
    }

    public function test_unapproved_product_detail_returns_404(): void
    {
        $product = Product::factory()->regulated(ComplianceStatus::REJECTED)->create();

        $this->getJson("/api/v1/products/{$product->slug}")->assertNotFound();
        $this->get("/products/{$product->slug}")->assertNotFound();
    }

    public function test_search_matches_name_brand_model_and_specs(): void
    {
        $product = Product::factory()->create(['name' => 'Turret Camera', 'model' => 'DS-2CD2347']);
        $product->specifications()->create(['name' => 'Lens', 'value' => 'Varifocal 2.8-12mm']);
        Product::factory()->create(['name' => 'Router']);

        $this->getJson('/api/v1/products?q=DS-2CD')->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/products?q=Varifocal')->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/products?q='.urlencode($product->brand->name))->assertJsonPath('data.0.id', $product->id);
    }

    public function test_category_filter_includes_subcategories_and_sorting_works(): void
    {
        $parent = Category::factory()->create(['slug' => 'cctv']);
        $child = Category::factory()->create(['parent_id' => $parent->id]);
        $cheap = Product::factory()->create(['category_id' => $child->id, 'price' => '1000.00']);
        $dear = Product::factory()->create(['category_id' => $parent->id, 'price' => '9000.00']);
        Product::factory()->create();

        $this->getJson('/api/v1/products?category=cctv&sort=price_desc')
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $dear->id)
            ->assertJsonPath('data.1.id', $cheap->id);
    }

    public function test_storefront_pages_render(): void
    {
        $product = Product::factory()->create();

        $this->get('/')->assertOk();
        $this->get('/shop')->assertOk();
        $this->get("/products/{$product->slug}")->assertOk();
        $this->get('/compare?ids[]='.$product->id)->assertOk();
    }
}
