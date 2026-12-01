<?php

namespace Tests\Feature\Admin;

use App\Models\Product;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** PRD §4.2 / §13.14 — permissions enforced server-side. */
class RbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessControlSeeder::class);
    }

    public function test_customers_cannot_access_admin(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
    }

    public function test_inactive_staff_are_blocked(): void
    {
        $staff = User::factory()->staff('super_admin')->create();
        $staff->forceFill(['is_active' => false])->save();

        $this->actingAs($staff)->get('/admin')->assertForbidden();
    }

    public function test_role_permissions_are_enforced_per_action(): void
    {
        $finance = User::factory()->staff('finance_manager')->create();
        $this->actingAs($finance)->get('/admin')->assertOk();
        $this->actingAs($finance)->get('/admin/products')->assertForbidden();
        $this->actingAs($finance)->get('/admin/audit-logs')->assertForbidden();

        $compliance = User::factory()->staff('compliance_manager')->create();
        $this->actingAs($compliance)->get('/admin/compliance')->assertOk();
        $this->actingAs($compliance)->get('/admin/audit-logs')->assertOk();
    }

    public function test_super_admin_can_do_everything(): void
    {
        $admin = User::factory()->staff('super_admin')->create();
        $product = Product::factory()->create();

        foreach (['/admin', '/admin/products', '/admin/products/create', "/admin/products/{$product->id}/edit", '/admin/compliance', '/admin/rfqs', '/admin/audit-logs'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_product_update_is_audited(): void
    {
        $manager = User::factory()->staff('inventory_manager')->create();
        $product = Product::factory()->create();

        $payload = [
            ...$product->only(['sku', 'name', 'category_id', 'brand_id', 'model', 'low_stock_threshold']),
            'source' => 'NEMTEK_OWNED', 'fulfillment_method' => 'NEMTEK_WAREHOUSE', 'cost_price' => '70000', 'price' => '125000',
            'availability' => 'IN_STOCK', 'regulatory_class' => 'STANDARD', 'is_featured' => false, 'specifications' => [],
        ];

        $this->actingAs($manager)->put(route('admin.products.update', $product), $payload)->assertSessionHasNoErrors();

        $this->assertSame('125000.00', $product->fresh()->price);
        $this->assertDatabaseHas('audit_logs', ['action' => 'product.updated', 'actor_id' => $manager->id]);
    }
}
