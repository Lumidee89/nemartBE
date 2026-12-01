<?php

namespace App\Services\Quotations;

use App\Enums\InventorySource;
use App\Enums\QuotationStatus;
use App\Enums\RfqStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Address;
use App\Models\Order;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\Rfq;
use App\Models\User;
use App\Notifications\QuotationSent;
use App\Services\Audit\AuditLogger;
use App\Services\Orders\OrderStateMachine;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/** RFQ → quotation → order (PRD §6.7, §7.3). */
class QuotationService
{
    public function __construct(
        private readonly OrderStateMachine $states,
        private readonly AuditLogger $audit,
    ) {}

    public function draftFromRfq(Rfq $rfq, User $staff): Quotation
    {
        return DB::transaction(function () use ($rfq, $staff) {
            $quotation = $rfq->quotations()->create([
                'user_id' => $rfq->user_id,
                'currency' => config('nemart.currency'),
                'valid_until' => now()->addDays((int) config('nemart.quotation_validity_days', 14)),
                'prepared_by' => $staff->id,
            ]);

            foreach ($rfq->items as $item) {
                $price = $item->product_id ? (string) Product::withTrashed()->find($item->product_id)?->price : '0.00';
                $quotation->items()->create([
                    'product_id' => $item->product_id,
                    'description' => $item->description,
                    'quantity' => $item->quantity,
                    'unit_price' => $price ?: '0.00',
                    'line_total' => Money::fromMinor(Money::toMinor($price ?: '0') * $item->quantity),
                ]);
            }

            $this->recalculate($quotation);
            if ($rfq->status === RfqStatus::SUBMITTED) {
                $rfq->update(['status' => RfqStatus::UNDER_REVIEW]);
            }
            $this->audit->log('quotation.drafted', $quotation, actor: $staff);

            return $quotation;
        });
    }

    /** @param list<array{product_id?: ?string, description: string, quantity: int, unit_price: string, lead_time_days?: ?int}> $items */
    public function update(Quotation $quotation, array $data, array $items, User $staff): Quotation
    {
        if ($quotation->status !== QuotationStatus::DRAFT) {
            throw new BusinessRuleException('Only draft quotations can be edited.');
        }

        return DB::transaction(function () use ($quotation, $data, $items, $staff) {
            $quotation->fill(array_intersect_key($data, array_flip(['delivery_fee', 'valid_until', 'notes', 'terms'])));
            $quotation->items()->delete();
            foreach ($items as $item) {
                $quotation->items()->create([
                    'product_id' => $item['product_id'] ?? null,
                    'description' => $item['description'],
                    'quantity' => (int) $item['quantity'],
                    'unit_price' => Money::fromMinor(Money::toMinor($item['unit_price'])),
                    'line_total' => Money::fromMinor(Money::toMinor($item['unit_price']) * (int) $item['quantity']),
                    'lead_time_days' => $item['lead_time_days'] ?? null,
                ]);
            }
            $this->recalculate($quotation);
            $this->audit->log('quotation.updated', $quotation, actor: $staff);

            return $quotation;
        });
    }

    public function send(Quotation $quotation, User $staff): Quotation
    {
        if ($quotation->status !== QuotationStatus::DRAFT) {
            throw new BusinessRuleException('This quotation has already been sent.');
        }
        if ($quotation->items()->count() === 0 || Money::toMinor($quotation->total) <= 0) {
            throw new BusinessRuleException('Add priced items before sending the quotation.');
        }

        $quotation->forceFill(['status' => QuotationStatus::SENT, 'sent_at' => now()])->save();
        $quotation->rfq->update(['status' => RfqStatus::QUOTED]);
        $this->audit->log('quotation.sent', $quotation, actor: $staff);

        $recipient = $quotation->user ?? Notification::route('mail', $quotation->rfq->email);
        $recipient->notify(new QuotationSent($quotation));

        return $quotation;
    }

    public function decline(Quotation $quotation, User $customer): Quotation
    {
        $this->assertCustomer($quotation, $customer);
        if ($quotation->status !== QuotationStatus::SENT) {
            throw new BusinessRuleException('This quotation can no longer be declined.');
        }

        $quotation->forceFill(['status' => QuotationStatus::DECLINED, 'responded_at' => now()])->save();
        $quotation->rfq->update(['status' => RfqStatus::DECLINED]);
        $this->audit->log('quotation.declined', $quotation, actor: $customer);

        return $quotation;
    }

    /** Accepting converts the quotation into a PENDING_PAYMENT order at the quoted prices. */
    public function accept(Quotation $quotation, User $customer, Address $address): Order
    {
        $this->assertCustomer($quotation, $customer);
        if ($address->user_id !== $customer->id) {
            throw new BusinessRuleException('Invalid delivery address.');
        }

        return DB::transaction(function () use ($quotation, $customer, $address) {
            $quotation = Quotation::query()->lockForUpdate()->findOrFail($quotation->id);
            if (! $quotation->canBeAccepted()) {
                throw new BusinessRuleException($quotation->isExpired() ? 'This quotation has expired. Please request a new one.' : 'This quotation can no longer be accepted.');
            }

            $quotation->load('items.product');
            $regulated = false;
            foreach ($quotation->items as $item) {
                if ($item->product && ! $item->product->isComplianceCleared()) {
                    throw new BusinessRuleException("{$item->description} requires compliance approval before it can be ordered.");
                }
                $regulated = $regulated || ($item->product?->regulatory_class->requiresApproval() ?? false);
            }

            $order = Order::create([
                'user_id' => $customer->id,
                'currency' => $quotation->currency,
                'subtotal' => $quotation->subtotal,
                'delivery_fee' => $quotation->delivery_fee,
                'total' => $quotation->total,
                'shipping_address' => $address->only(['label', 'recipient_name', 'phone', 'line1', 'line2', 'city', 'state', 'postal_code', 'country']),
                'contact_email' => $customer->email,
                'contact_phone' => $address->phone,
                'customer_notes' => "From quotation {$quotation->reference}",
                'requires_compliance_check' => $regulated,
                'reserved_until' => now()->addHours((int) config('nemart.quotation_payment_hours', 72)),
                'quotation_id' => $quotation->id,
            ]);

            foreach ($quotation->items as $item) {
                $order->items()->create([
                    'product_id' => $item->product_id,
                    'sku' => $item->product?->sku ?? 'CUSTOM',
                    'name' => $item->description,
                    // Quoted goods are procured for the order rather than taken from shelf stock.
                    'source' => $item->product?->source ?? InventorySource::THIRD_PARTY_SOURCED,
                    'supplier_id' => $item->product?->supplier_id,
                    'regulatory_class' => $item->product?->regulatory_class->value ?? 'STANDARD',
                    'unit_price' => $item->unit_price,
                    'quantity' => $item->quantity,
                    'line_total' => $item->line_total,
                ]);
            }

            $this->states->recordCreated($order, $customer);
            $quotation->forceFill(['status' => QuotationStatus::ACCEPTED, 'responded_at' => now(), 'order_id' => $order->id])->save();
            $quotation->rfq->update(['status' => RfqStatus::ACCEPTED]);
            $this->audit->log('quotation.accepted', $quotation, new: ['order' => $order->reference], actor: $customer);

            return $order;
        });
    }

    public function expireOverdue(): int
    {
        $n = 0;
        foreach (Quotation::query()->where('status', QuotationStatus::SENT)->whereNotNull('valid_until')->whereDate('valid_until', '<', today())->get() as $q) {
            $q->forceFill(['status' => QuotationStatus::EXPIRED])->save();
            $n++;
        }

        return $n;
    }

    private function recalculate(Quotation $quotation): void
    {
        $sub = $quotation->items()->get()->sum(fn ($i) => Money::toMinor($i->line_total));
        $quotation->forceFill([
            'subtotal' => Money::fromMinor($sub),
            'total' => Money::fromMinor($sub + Money::toMinor($quotation->delivery_fee)),
        ])->save();
    }

    private function assertCustomer(Quotation $quotation, User $customer): void
    {
        $owns = $quotation->user_id === $customer->id
            || ($quotation->user_id === null && strcasecmp($quotation->rfq->email, $customer->email) === 0);

        if (! $owns) {
            abort(404);
        }

        if ($quotation->user_id === null) {
            $quotation->forceFill(['user_id' => $customer->id])->save();
        }
    }
}
