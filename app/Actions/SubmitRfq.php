<?php

namespace App\Actions;

use App\Models\Rfq;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\StaffNotifier;
use Illuminate\Support\Facades\DB;

/**
 * RFQ & Quotations module — customer submission (PRD §6.7, §7.3).
 * Shared by the web form and the mobile API.
 */
class SubmitRfq
{
    public function __construct(private readonly AuditLogger $audit) {}

    public static function rules(): array
    {
        return [
            'contact_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'company' => ['nullable', 'string', 'max:255'],
            'delivery_location' => ['nullable', 'string', 'max:255'],
            'needed_by' => ['nullable', 'date', 'after:today'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['nullable', 'uuid', 'exists:products,id'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'items.*.specifications' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function __invoke(array $data, ?User $user = null): Rfq
    {
        return DB::transaction(function () use ($data, $user) {
            $rfq = new Rfq(collect($data)->except('items')->all());
            $rfq->user_id = $user?->id;
            $rfq->save();

            foreach ($data['items'] as $item) {
                $rfq->items()->create($item);
            }

            $this->audit->log('rfq.submitted', $rfq, new: ['reference' => $rfq->reference], actor: $user);
            app(StaffNotifier::class)->notify('rfqs.manage', "New RFQ {$rfq->reference}", "{$rfq->contact_name}".($rfq->company ? " ({$rfq->company})" : '').' requested a quotation.', route('admin.rfqs.index'), 'rfq');

            return $rfq;
        });
    }
}
