<?php

namespace App\Services\Accounts;

use App\Enums\OrderStatus;
use App\Enums\RefundStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Order;
use App\Models\Refund;
use App\Models\Rfq;
use App\Models\User;
use App\Services\Orders\OrderCancellationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Customer self-service account deletion (required by Google Play and the NDPA).
 *
 * Personal data is erased: profile, addresses, cart, wishlist, reviews, devices,
 * notifications, sign-ins, and contact details on quote requests. Orders and
 * payments are kept, anonymised, because tax and accounting law requires sales
 * records to be retained. The user row stays (orders point at it) but its name,
 * email, phone and password are replaced, so nobody can sign in to it again.
 */
class AccountDeletionService
{
    /** Orders that are paid and still being fulfilled block deletion. */
    private const ACTIVE = [
        OrderStatus::PAYMENT_CONFIRMED,
        OrderStatus::PROCESSING,
        OrderStatus::PROCUREMENT_PENDING,
        OrderStatus::READY_FOR_DISPATCH,
        OrderStatus::SHIPPED,
    ];

    public function __construct(private readonly OrderCancellationService $cancellations) {}

    public function delete(User $user): void
    {
        if ($user->account_deleted_at) {
            return;
        }

        if ($user->is_staff) {
            throw new BusinessRuleException('Staff accounts can’t be deleted here. Ask a super admin to deactivate your account.');
        }

        $active = $user->orders()->whereIn('status', self::ACTIVE)->pluck('reference');
        if ($active->isNotEmpty()) {
            throw new BusinessRuleException('You have orders in progress ('.$active->implode(', ').'). You can delete your account once they are delivered or cancelled.');
        }

        $refunding = Refund::query()->where('status', RefundStatus::PENDING)
            ->whereIn('order_id', $user->orders()->select('id'))->exists();
        if ($refunding) {
            throw new BusinessRuleException('A refund to you is still being processed. You can delete your account once it completes.');
        }

        // Unpaid orders are cancelled first (this also checks for a last-second payment).
        foreach ($user->orders()->where('status', OrderStatus::PENDING_PAYMENT)->get() as $order) {
            /** @var Order $order */
            $this->cancellations->cancel($order, $user, 'Customer deleted their account', 'user');
        }

        DB::transaction(function () use ($user) {
            $user->addresses()->delete();
            $user->profile()->delete();
            $user->cart()->delete();
            $user->wishlist()->delete();
            $user->reviews()->delete();
            $user->deviceTokens()->delete();
            $user->notifications()->delete();
            $user->tokens()->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();

            Rfq::query()->where('user_id', $user->id)->update([
                'user_id' => null,
                'contact_name' => 'Deleted customer',
                'email' => 'deleted@invalid.invalid',
                'phone' => null,
                'company' => null,
            ]);

            $user->forceFill([
                'name' => 'Deleted customer',
                'email' => 'deleted-'.$user->id.'@deleted.invalid',
                'phone' => null,
                'password' => Str::random(64),
                'remember_token' => null,
                'email_verified_at' => null,
                'is_active' => false,
                'account_deleted_at' => now(),
            ])->save();
        });
    }
}
