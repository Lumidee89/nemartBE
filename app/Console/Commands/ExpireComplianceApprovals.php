<?php

namespace App\Console\Commands;

use App\Enums\ComplianceStatus;
use App\Enums\PublicationStatus;
use App\Models\Product;
use App\Models\RegulatoryDocument;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\StaffNotifier;
use Illuminate\Console\Command;

/**
 * Enforces approval validity (PRD §7.4 step 7): when the latest approval's
 * "valid until" date passes, the product is marked EXPIRED and unpublished
 * until Compliance re-approves it. Expiring documents are flagged too.
 */
class ExpireComplianceApprovals extends Command
{
    protected $signature = 'nemart:expire-compliance';

    protected $description = 'Expire compliance approvals and documents past their validity date';

    public function handle(AuditLogger $audit, StaffNotifier $staff): int
    {
        $expired = 0;

        $products = Product::query()->where('compliance_status', ComplianceStatus::APPROVED)
            ->where('regulatory_class', '!=', 'STANDARD')
            ->with(['approvals' => fn ($q) => $q->limit(1)])
            ->get();

        foreach ($products as $product) {
            $latest = $product->approvals->first();
            if (! $latest?->valid_until || ! $latest->valid_until->endOfDay()->isPast()) {
                continue;
            }

            $product->forceFill(['compliance_status' => ComplianceStatus::EXPIRED, 'publication_status' => PublicationStatus::DRAFT])->save();
            $audit->log('compliance.expired', $product, ['compliance_status' => 'APPROVED'], ['compliance_status' => 'EXPIRED'], ['valid_until' => $latest->valid_until->toDateString()]);
            $staff->notify('compliance.review', "Approval expired: {$product->name}", "{$product->sku} was unpublished until it is re-approved.", route('admin.products.edit', $product), 'compliance');
            $expired++;
        }

        $docs = RegulatoryDocument::query()->where('status', 'VERIFIED')->whereNotNull('expires_at')->whereDate('expires_at', '<', today())->update(['status' => 'EXPIRED']);

        $this->info("Expired {$expired} approval(s) and {$docs} document(s).");

        return self::SUCCESS;
    }
}
