<?php

namespace App\Services\Compliance;

use App\Enums\ComplianceStatus;
use App\Enums\PublicationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Product;
use App\Models\ProductApproval;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\StaffNotifier;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Compliance & Product Approvals module (PRD §6.15, §7.4).
 */
class ProductApprovalService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /** Staff submit a regulated product for compliance review. */
    public function submitForReview(Product $product, User $actor): Product
    {
        if (! $product->regulatory_class->requiresApproval()) {
            throw new BusinessRuleException('Standard products do not require compliance review.');
        }

        if ($product->regulatoryDocuments()->count() === 0) {
            throw new BusinessRuleException('Attach the required compliance documents before submitting for review.');
        }

        $old = $product->compliance_status;
        $product->compliance_status = ComplianceStatus::PENDING_REVIEW;
        $product->save();

        app(StaffNotifier::class)->notify('compliance.review', 'Compliance review requested', "{$product->name} ({$product->sku}) is awaiting a decision.", route('admin.compliance.index'), 'compliance');
        $this->audit->log('compliance.submitted', $product, ['compliance_status' => $old], ['compliance_status' => ComplianceStatus::PENDING_REVIEW], actor: $actor);

        return $product;
    }

    public function approve(Product $product, User $reviewer, string $reason, ?CarbonInterface $validUntil = null): ProductApproval
    {
        return $this->decide($product, $reviewer, ComplianceStatus::APPROVED, $reason, $validUntil);
    }

    /** Rejection also unpublishes the product so it can no longer transact. */
    public function reject(Product $product, User $reviewer, string $reason): ProductApproval
    {
        return $this->decide($product, $reviewer, ComplianceStatus::REJECTED, $reason);
    }

    private function decide(Product $product, User $reviewer, ComplianceStatus $decision, string $reason, ?CarbonInterface $validUntil = null): ProductApproval
    {
        if (! $reviewer->hasPermission('compliance.review')) {
            throw new BusinessRuleException('Only authorized compliance reviewers can record approval decisions.');
        }

        if (! $product->regulatory_class->requiresApproval()) {
            throw new BusinessRuleException('Standard products do not require compliance decisions.');
        }

        if (trim($reason) === '') {
            throw new BusinessRuleException('A reason is required for every compliance decision.');
        }

        return DB::transaction(function () use ($product, $reviewer, $decision, $reason, $validUntil) {
            $old = ['compliance_status' => $product->compliance_status, 'publication_status' => $product->publication_status];

            $approval = $product->approvals()->create([
                'reviewer_id' => $reviewer->getKey(),
                'decision' => $decision,
                'reason' => $reason,
                'valid_until' => $validUntil,
            ]);

            $product->compliance_status = $decision;

            // Documents reviewed in this decision take its outcome.
            $product->regulatoryDocuments()->where('status', 'PENDING')
                ->update(['status' => $decision === ComplianceStatus::APPROVED ? 'VERIFIED' : 'REJECTED']);

            if ($decision === ComplianceStatus::REJECTED && $product->publication_status === PublicationStatus::PUBLISHED) {
                $product->publication_status = PublicationStatus::DRAFT;
            }

            $product->save();

            $this->audit->log('compliance.'.strtolower($decision->value), $product, $old, [
                'compliance_status' => $product->compliance_status,
                'publication_status' => $product->publication_status,
            ], ['reason' => $reason, 'valid_until' => $validUntil?->toDateString()], $reviewer);

            return $approval;
        });
    }
}
