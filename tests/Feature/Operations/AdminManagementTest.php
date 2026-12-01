<?php

namespace Tests\Feature\Operations;

use App\Enums\ComplianceStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Support\SupportService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

class AdminManagementTest extends OperationsTestCase
{
    public function test_all_admin_pages_render_for_super_admin(): void
    {
        $admin = User::factory()->staff('super_admin')->create();
        $supplier = Supplier::factory()->create();
        $order = $this->deliver($this->pay($this->placeOrder([[$this->product(attrs: ['warranty_months' => 12]), 1]])));
        $case = app(SupportService::class)->open($this->customer, ['type' => 'SUPPORT', 'subject' => 'Hi', 'message' => 'Hello']);

        foreach ([
            'admin.categories.index', 'admin.brands.index', 'admin.suppliers.index', 'admin.procurement.index', 'admin.customers.index',
            'admin.staff.index', 'admin.promotions.index', 'admin.reviews.index', 'admin.support.index', 'admin.reports.index', 'admin.rfqs.index',
        ] as $route) {
            $this->actingAs($admin)->get(route($route))->assertOk();
        }
        $this->actingAs($admin)->get(route('admin.suppliers.show', $supplier))->assertOk();
        $this->actingAs($admin)->get(route('admin.customers.show', $this->customer))->assertOk();
        $this->actingAs($admin)->get(route('admin.support.show', $case))->assertOk();
        $this->actingAs($admin)->get(route('admin.reports.export', 'orders'))->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->actingAs($this->customer)->get(route('support.show', $case))->assertOk();
        $this->actingAs($this->customer)->get(route('quotations.index'))->assertOk();
    }

    public function test_category_and_brand_crud_with_guards(): void
    {
        $manager = User::factory()->staff('super_admin')->create();
        $this->actingAs($manager)->post(route('admin.categories.store'), ['name' => 'Body Cameras', 'regulatory_class' => 'STANDARD', 'is_active' => true])->assertSessionHasNoErrors();
        $cat = Category::where('name', 'Body Cameras')->first();
        $this->assertSame('body-cameras', $cat->slug);

        Product::factory()->create(['category_id' => $cat->id]);
        $this->actingAs($manager)->delete(route('admin.categories.destroy', $cat))->assertSessionHas('error');

        $this->actingAs($manager)->post(route('admin.brands.store'), ['name' => 'Axon', 'is_active' => true])->assertSessionHasNoErrors();
        $this->assertTrue(Brand::where('slug', 'axon')->exists());
    }

    public function test_staff_creation_sends_setup_link_and_self_lockout_is_prevented(): void
    {
        Notification::fake();
        $admin = User::factory()->staff('super_admin')->create();

        $this->actingAs($admin)->post(route('admin.staff.store'), ['name' => 'New Hire', 'email' => 'hire@example.com', 'roles' => ['order_manager']])->assertSessionHasNoErrors();
        $hire = User::where('email', 'hire@example.com')->first();
        $this->assertTrue($hire->is_staff);
        $this->assertTrue($hire->hasPermission('orders.manage'));
        Notification::assertSentTo($hire, ResetPassword::class);

        $this->actingAs($admin)->put(route('admin.staff.update', $admin), ['roles' => ['order_manager'], 'is_active' => true])->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->hasRole('super_admin'));
    }

    public function test_non_admins_cannot_manage_staff_or_see_reports(): void
    {
        $support = User::factory()->staff('customer_support')->create();
        $this->actingAs($support)->get(route('admin.staff.index'))->assertForbidden();
        $this->actingAs($support)->get(route('admin.reports.index'))->assertForbidden();
    }

    public function test_deactivated_customer_is_signed_out_of_api(): void
    {
        $this->customer->createToken('app');
        $admin = User::factory()->staff('super_admin')->create();
        $this->actingAs($admin)->post(route('admin.customers.toggle', $this->customer));

        $this->assertFalse($this->customer->fresh()->is_active);
        $this->assertSame(0, $this->customer->tokens()->count());
    }

    public function test_compliance_expiry_unpublishes_product(): void
    {
        $product = Product::factory()->regulated(ComplianceStatus::APPROVED)->create();
        $reviewer = User::factory()->staff('compliance_manager')->create();
        $product->approvals()->create(['reviewer_id' => $reviewer->id, 'decision' => 'APPROVED', 'reason' => 'ok', 'valid_until' => now()->subDay()]);

        $this->artisan('nemart:expire-compliance')->assertSuccessful();

        $this->assertSame('EXPIRED', $product->fresh()->compliance_status->value);
        $this->assertFalse($product->fresh()->isPurchasable());
    }
}
