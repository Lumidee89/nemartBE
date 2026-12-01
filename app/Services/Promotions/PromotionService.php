<?php

namespace App\Services\Promotions;

use App\Enums\PromotionType;
use App\Exceptions\BusinessRuleException;
use App\Models\Order;
use App\Models\Promotion;
use App\Models\PromotionRedemption;
use App\Models\User;
use App\Support\Money;

/** Promotions & discounts — validated server-side only (PRD §6.11). */
class PromotionService
{
    /** @return array{0: Promotion, 1: int} promotion and discount in kobo */
    public function evaluate(string $code, User $user, int $subtotalMinor): array
    {
        $promotion = Promotion::query()->where('code', strtoupper(trim($code)))->first();

        if (! $promotion || ! $promotion->is_active) {
            throw new BusinessRuleException('This promo code is not valid.');
        }
        if ($promotion->starts_at && $promotion->starts_at->isFuture()) {
            throw new BusinessRuleException('This promo code is not active yet.');
        }
        if ($promotion->ends_at && $promotion->ends_at->isPast()) {
            throw new BusinessRuleException('This promo code has expired.');
        }
        if ($promotion->usage_limit !== null && $promotion->used_count >= $promotion->usage_limit) {
            throw new BusinessRuleException('This promo code has been fully redeemed.');
        }
        if ($promotion->per_user_limit !== null
            && PromotionRedemption::query()->where('promotion_id', $promotion->id)->where('user_id', $user->id)->count() >= $promotion->per_user_limit) {
            throw new BusinessRuleException('You have already used this promo code.');
        }
        if ($promotion->min_subtotal !== null && $subtotalMinor < Money::toMinor($promotion->min_subtotal)) {
            throw new BusinessRuleException('Spend at least ₦'.number_format((float) $promotion->min_subtotal).' to use this code.');
        }

        $discount = $promotion->type === PromotionType::PERCENT
            ? intdiv($subtotalMinor * Money::toMinor($promotion->value), 10000) // value is a percentage, e.g. 10.00
            : Money::toMinor($promotion->value);

        if ($promotion->max_discount !== null) {
            $discount = min($discount, Money::toMinor($promotion->max_discount));
        }

        return [$promotion, max(0, min($discount, $subtotalMinor))];
    }

    public function redeem(Promotion $promotion, Order $order, int $discountMinor): void
    {
        $promotion->redemptions()->create(['order_id' => $order->id, 'user_id' => $order->user_id, 'amount' => Money::fromMinor($discountMinor)]);
        $promotion->increment('used_count');
    }

    /** Give the redemption back when an unpaid order is cancelled. */
    public function release(Order $order): void
    {
        foreach (PromotionRedemption::query()->where('order_id', $order->id)->get() as $redemption) {
            $redemption->promotion()->where('used_count', '>', 0)->decrement('used_count');
            $redemption->delete();
        }
    }
}
