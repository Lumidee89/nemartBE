<?php

namespace Tests\Feature\Compliance;

use App\Enums\ComplianceStatus;
use App\Enums\PublicationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Product;
use App\Models\User;
use App\Services\Catalogue\ProductPublisher;
use App\Services\Compliance\ProductApprovalService;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** PRD §6.15 / §7.4 */
class ApprovalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessControlSeeder::class);
    }

    public function test_unapproved_regulated_product_cannot_be_published(): void
    {
        $product = Product::factory()->draft()->regulated(ComplianceStatus::PENDING_REVIEW)->create();
        $admin = User::factory()->staff('super_admin')->create();

        $this->expectException(BusinessRuleException::class);
        app(ProductPublisher::class)->publish($product, $admin);
    }

    public function test_compliance_manager_approval_records_reviewer_reason_and_audit(): void
    {
        $product = Product::factory()->draft()->regulated(ComplianceStatus::PENDING_REVIEW)->create();
        $reviewer = User::factory()->staff('compliance_manager')->create();

        $this->actingAs($reviewer)
            ->post(route('admin.compliance.decide', $product), ['decision' => 'APPROVED', 'reason' => 'EUC verified, permit valid.'])
            ->assertRedirect();

        $this->assertSame(ComplianceStatus::APPROVED, $product->fresh()->compliance_status);
        $this->assertDatabaseHas('product_approvals', ['product_id' => $product->id, 'reviewer_id' => $reviewer->id, 'decision' => 'APPROVED']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'compliance.approved', 'actor_id' => $reviewer->id, 'auditable_id' => $product->id]);

        app(ProductPublisher::class)->publish($product->fresh(), $reviewer);
        $this->assertSame(PublicationStatus::PUBLISHED, $product->fresh()->publication_status);
    }

    public function test_rejection_unpublishes_product(): void
    {
        $product = Product::factory()->regulated(ComplianceStatus::APPROVED)->create();
        $reviewer = User::factory()->staff('compliance_manager')->create();

        app(ProductApprovalService::class)->reject($product, $reviewer, 'Licence expired.');

        $product->refresh();
        $this->assertSame(ComplianceStatus::REJECTED, $product->compliance_status);
        $this->assertSame(PublicationStatus::DRAFT, $product->publication_status);
        $this->assertFalse($product->isPurchasable());
    }

    public function test_non_compliance_staff_cannot_record_decisions(): void
    {
        $product = Product::factory()->draft()->regulated()->create();
        $inventory = User::factory()->staff('inventory_manager')->create();

        $this->actingAs($inventory)
            ->post(route('admin.compliance.decide', $product), ['decision' => 'APPROVED', 'reason' => 'Looks fine to me'])
            ->assertForbidden();

        $this->assertDatabaseCount('product_approvals', 0);
    }

    public function test_submission_requires_documents(): void
    {
        $product = Product::factory()->draft()->regulated(ComplianceStatus::DOCUMENTS_REQUIRED)->create();
        $staff = User::factory()->staff('procurement_manager')->create();

        $this->actingAs($staff)->post(route('admin.products.submit-review', $product))->assertSessionHas('error');
        $this->assertSame(ComplianceStatus::DOCUMENTS_REQUIRED, $product->fresh()->compliance_status);
    }
}
