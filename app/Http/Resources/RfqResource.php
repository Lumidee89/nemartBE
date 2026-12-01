<?php

namespace App\Http\Resources;

use App\Models\Rfq;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Rfq */
class RfqResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'contact_name' => $this->contact_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'company' => $this->company,
            'delivery_location' => $this->delivery_location,
            'needed_by' => $this->needed_by?->toDateString(),
            'notes' => $this->notes,
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($i) => $i->only(['id', 'product_id', 'description', 'quantity', 'specifications']))),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
