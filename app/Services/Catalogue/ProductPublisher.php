<?php

namespace App\Services\Catalogue;

use App\Enums\AvailabilityStatus;
use App\Enums\PublicationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Product;
use App\Models\User;
use App\Services\Audit\AuditLogger;

/**
 * Enforces the pre-publication checks from PRD §6.6 step 6 and §7.4.
 */
class ProductPublisher
{
    public function __construct(private readonly AuditLogger $audit) {}

    /** @return list<string> */
    public function publicationBlockers(Product $product): array
    {
        $blockers = [];

        if (! $product->isComplianceCleared()) {
            $blockers[] = 'Regulated product has not been approved by Compliance.';
        }

        if ($product->availability === AvailabilityStatus::UNVERIFIED) {
            $blockers[] = 'Availability must be verified before publishing.';
        }

        if ((float) $product->price <= 0) {
            $blockers[] = 'A selling price must be set.';
        }

        if ($product->supplier_id && ! $product->supplierProducts()->where('image_use_authorized', true)->exists()) {
            $blockers[] = 'Supplier image/specification use has not been authorized.';
        }

        return $blockers;
    }

    public function publish(Product $product, User $actor): Product
    {
        $blockers = $this->publicationBlockers($product);

        if ($blockers !== []) {
            throw new BusinessRuleException('Cannot publish: '.implode(' ', $blockers));
        }

        return $this->transition($product, PublicationStatus::PUBLISHED, $actor);
    }

    public function unpublish(Product $product, User $actor): Product
    {
        return $this->transition($product, PublicationStatus::DRAFT, $actor);
    }

    private function transition(Product $product, PublicationStatus $status, User $actor): Product
    {
        $old = $product->publication_status;
        $product->publication_status = $status;
        $product->published_at = $status === PublicationStatus::PUBLISHED ? ($product->published_at ?? now()) : $product->published_at;
        $product->updated_by = $actor->getKey();
        $product->save();

        $this->audit->log('product.'.strtolower($status->value), $product, ['publication_status' => $old], ['publication_status' => $status], actor: $actor);

        return $product;
    }
}
