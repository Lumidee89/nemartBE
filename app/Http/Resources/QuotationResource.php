<?php

namespace App\Http\Resources;

use App\Models\Quotation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Quotation */
class QuotationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'rfq_reference' => $this->rfq?->reference,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'currency' => $this->currency,
            'subtotal' => $this->subtotal,
            'delivery_fee' => $this->delivery_fee,
            'total' => $this->total,
            'valid_until' => $this->valid_until?->toDateString(),
            'is_expired' => $this->isExpired(),
            'can_accept' => $this->canBeAccepted(),
            'notes' => $this->notes,
            'terms' => $this->terms,
            'order_id' => $this->order_id,
            'sent_at' => $this->sent_at?->toIso8601String(),
            'items' => $this->whenLoaded('items', fn () => $this->items->map->only(['description', 'quantity', 'unit_price', 'line_total', 'lead_time_days'])),
        ];
    }
}
