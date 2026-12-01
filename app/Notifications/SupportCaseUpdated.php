<?php

namespace App\Notifications;

use App\Models\SupportCase;

class SupportCaseUpdated extends NemartNotification
{
    public function __construct(public SupportCase $case, public string $headline)
    {
        parent::__construct();
    }

    protected function content(object $notifiable): array
    {
        return [
            'title' => "{$this->headline} ({$this->case->reference})",
            'body' => "Regarding: {$this->case->subject}",
            'url' => route('support.show', $this->case),
            'kind' => 'support',
            'data' => ['support_case_id' => $this->case->id],
        ];
    }
}
