<?php

namespace App\Http\Resources;

use App\Enums\FulfillmentStatus;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Customer-facing order. Exposes order, payment and fulfillment/delivery
 * state separately, never supplier or cost data.
 *
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'payment_status' => $this->payment_status->value,
            'payment_status_label' => $this->payment_status->label(),
            'currency' => $this->currency,
            'subtotal' => $this->subtotal,
            'delivery_fee' => $this->delivery_fee,
            'discount_total' => $this->discount_total,
            'promotion_code' => $this->promotion_code,
            'quotation_id' => $this->quotation_id,
            'total' => $this->total,
            'refunded_total' => $this->refunded_total,
            'item_count' => $this->whenLoaded('items', fn () => (int) $this->items->sum('quantity')),
            'can_pay' => $this->canBePaid(),
            'can_cancel' => $this->canBeCancelledByCustomer(),
            'reserved_until' => $this->reserved_until?->toIso8601String(),
            'requires_compliance_check' => $this->requires_compliance_check,
            'shipping_address' => $this->shipping_address,
            'customer_notes' => $this->customer_notes,
            'placed_at' => $this->created_at?->toIso8601String(),
            'paid_at' => $this->paid_at?->toIso8601String(),
            'delivered_at' => $this->delivered_at?->toIso8601String(),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($i) => [
                'id' => $i->id,
                'product_id' => $i->product_id,
                'slug' => $i->relationLoaded('product') ? $i->product?->slug : null,
                'image' => $i->relationLoaded('product') ? $i->product?->primaryImage?->url : null,
                'category_slug' => $i->relationLoaded('product') ? $i->product?->category?->slug : null,
                'sku' => $i->sku,
                'name' => $i->name,
                'unit_price' => $i->unit_price,
                'quantity' => $i->quantity,
                'line_total' => $i->line_total,
                'fulfillment_id' => $i->fulfillment_id,
            ])),
            'shipments' => $this->whenLoaded('fulfillments', fn () => $this->fulfillments
                ->reject(fn ($f) => $f->status === FulfillmentStatus::CANCELLED && $this->status->value !== 'CANCELLED')
                ->values()
                ->map(fn ($f) => [
                    'id' => $f->id,
                    'reference' => $f->reference,
                    'status' => $f->status->value,
                    'status_label' => $f->status->label(),
                    'carrier' => $f->carrier,
                    'tracking_number' => $f->tracking_number,
                    'shipped_at' => $f->shipped_at?->toIso8601String(),
                    'delivered_at' => $f->delivered_at?->toIso8601String(),
                ])),
            'timeline' => $this->whenLoaded('history', fn () => $this->history->map(fn ($h) => [
                'status' => $h->to_status,
                'label' => ucwords(strtolower(str_replace('_', ' ', $h->to_status))),
                'at' => $h->created_at->toIso8601String(),
            ])),
        ];
    }
}
