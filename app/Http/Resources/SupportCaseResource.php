<?php

namespace App\Http\Resources;

use App\Models\SupportCase;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin SupportCase */
class SupportCaseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'resolution' => $this->resolution?->value,
            'subject' => $this->subject,
            'is_open' => $this->isOpen(),
            'order_reference' => $this->order?->reference,
            'item' => $this->orderItem ? "{$this->orderItem->quantity}× {$this->orderItem->name}" : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'messages' => $this->whenLoaded('messages', fn () => $this->messages->map(fn ($m) => [
                'id' => $m->id, 'body' => $m->body, 'from_staff' => $m->from_staff,
                'author' => $m->from_staff ? 'NEMART Support' : 'You', 'at' => $m->created_at->toIso8601String(),
            ])),
        ];
    }
}
