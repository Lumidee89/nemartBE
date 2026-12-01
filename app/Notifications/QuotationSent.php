<?php

namespace App\Notifications;

use App\Models\Quotation;

class QuotationSent extends NemartNotification
{
    public function __construct(public Quotation $quotation)
    {
        parent::__construct();
    }

    protected function content(object $notifiable): array
    {
        $q = $this->quotation;
        $until = $q->valid_until ? ' It is valid until '.$q->valid_until->toFormattedDateString().'.' : '';

        return [
            'title' => "Your quotation {$q->reference} is ready",
            'body' => "We've prepared a quotation for RFQ {$q->rfq->reference} totalling ₦".number_format((float) $q->total, 2).".{$until} Sign in with {$q->rfq->email} to review and accept it.",
            'url' => route('quotations.show', $q),
            'kind' => 'quotation',
            'data' => ['quotation_id' => $q->id],
        ];
    }
}
