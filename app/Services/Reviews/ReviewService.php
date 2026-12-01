<?php

namespace App\Services\Reviews;

use App\Enums\OrderStatus;
use App\Enums\ReviewStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Services\Audit\AuditLogger;

/** Reviews & ratings with moderation (PRD §6.9). */
class ReviewService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function canReview(User $user, Product $product): bool
    {
        if (! config('nemart.reviews_require_purchase')) {
            return true;
        }

        return OrderItem::query()->where('product_id', $product->id)
            ->whereHas('order', fn ($q) => $q->where('user_id', $user->id)->where('status', OrderStatus::DELIVERED))
            ->exists();
    }

    public function submit(User $user, Product $product, array $data): Review
    {
        if (! $this->canReview($user, $product)) {
            throw new BusinessRuleException('Only customers who received this product can review it.');
        }

        $review = Review::query()->updateOrCreate(
            ['product_id' => $product->id, 'user_id' => $user->id],
            [...$data, 'status' => ReviewStatus::PENDING],
        );
        $this->refreshRating($product);

        return $review;
    }

    public function moderate(Review $review, ReviewStatus $status, User $staff): Review
    {
        $review->forceFill(['status' => $status, 'moderated_by' => $staff->id, 'moderated_at' => now()])->save();
        $this->refreshRating($review->product);
        $this->audit->log('review.'.strtolower($status->value), $review, actor: $staff);

        return $review;
    }

    /** Only approved reviews count toward the public rating. */
    public function refreshRating(Product $product): void
    {
        $stats = Review::query()->where('product_id', $product->id)->where('status', ReviewStatus::APPROVED)
            ->selectRaw('COUNT(*) as c, COALESCE(AVG(rating), 0) as a')->first();

        $product->forceFill(['rating_count' => (int) $stats->c, 'rating_average' => round((float) $stats->a, 2)])->save();
    }
}
