<?php

namespace App\Services\Support;

use App\Enums\SupportCaseStatus;
use App\Enums\SupportCaseType;
use App\Enums\SupportResolution;
use App\Exceptions\BusinessRuleException;
use App\Models\Order;
use App\Models\SupportCase;
use App\Models\User;
use App\Notifications\SupportCaseUpdated;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\StaffNotifier;
use Illuminate\Support\Facades\DB;

/** Support, warranty and returns (PRD §6.10). */
class SupportService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function open(User $customer, array $data): SupportCase
    {
        $type = SupportCaseType::from($data['type']);
        $order = null;

        if (! empty($data['order_id'])) {
            $order = Order::query()->where('user_id', $customer->id)->findOrFail($data['order_id']);
        }

        if ($type !== SupportCaseType::SUPPORT) {
            if (! $order || empty($data['order_item_id'])) {
                throw new BusinessRuleException('Choose the order item this request is about.');
            }
            $item = $order->items()->findOrFail($data['order_item_id']);
            $this->assertEligible($type, $order, $item->product?->warranty_months);
        }

        return DB::transaction(function () use ($customer, $data, $type, $order) {
            $case = SupportCase::create([
                'user_id' => $customer->id,
                'type' => $type,
                'order_id' => $order?->id,
                'order_item_id' => $data['order_item_id'] ?? null,
                'subject' => $data['subject'],
            ]);
            $case->messages()->create(['user_id' => $customer->id, 'from_staff' => false, 'body' => $data['message']]);
            $this->audit->log('support.opened', $case, new: ['type' => $type->value], actor: $customer);
            app(StaffNotifier::class)->notify('support.manage', "New {$type->label()} case {$case->reference}", $case->subject, route('admin.support.show', $case), 'support');

            return $case;
        });
    }

    public function reply(SupportCase $case, User $author, string $body): SupportCase
    {
        $fromStaff = $author->is_staff && $author->id !== $case->user_id;

        if (! $case->isOpen() && ! $fromStaff) {
            throw new BusinessRuleException('This case is closed. Please open a new request.');
        }

        $case->messages()->create(['user_id' => $author->id, 'from_staff' => $fromStaff, 'body' => $body]);

        $case->forceFill(['status' => $fromStaff ? SupportCaseStatus::AWAITING_CUSTOMER : SupportCaseStatus::IN_PROGRESS])->save();

        if ($fromStaff) {
            $case->user->notify(new SupportCaseUpdated($case, 'New reply from NEMART support'));
        }

        return $case;
    }

    public function update(SupportCase $case, array $data, User $staff): SupportCase
    {
        $before = $case->only(['status', 'resolution', 'assigned_to']);

        if (isset($data['status'])) {
            $case->status = SupportCaseStatus::from($data['status']);
            $case->resolved_at = in_array($case->status, [SupportCaseStatus::RESOLVED, SupportCaseStatus::REJECTED, SupportCaseStatus::CLOSED], true) ? now() : null;
        }
        if (array_key_exists('resolution', $data)) {
            $case->resolution = $data['resolution'] ? SupportResolution::from($data['resolution']) : null;
        }
        if (array_key_exists('assigned_to', $data)) {
            $case->assigned_to = $data['assigned_to'];
        }
        $case->save();

        $this->audit->log('support.updated', $case, $before, $case->only(['status', 'resolution', 'assigned_to']), actor: $staff);

        if (($before['status'] ?? null) !== $case->status) {
            $case->user->notify(new SupportCaseUpdated($case, "Your request is now {$case->status->label()}"));
        }

        return $case;
    }

    private function assertEligible(SupportCaseType $type, Order $order, ?int $warrantyMonths): void
    {
        $deliveredAt = $order->delivered_at;

        if ($type === SupportCaseType::RETURN) {
            $days = (int) config('nemart.return_window_days', 7);
            if (! $deliveredAt || $deliveredAt->copy()->addDays($days)->isPast()) {
                throw new BusinessRuleException("Returns can be requested within {$days} days of delivery.");
            }
        }

        if ($type === SupportCaseType::WARRANTY) {
            if (! $deliveredAt) {
                throw new BusinessRuleException('Warranty claims can be made once the order is delivered.');
            }
            if ($warrantyMonths && $deliveredAt->copy()->addMonths($warrantyMonths)->isPast()) {
                throw new BusinessRuleException('This item is outside its warranty period.');
            }
        }
    }
}
