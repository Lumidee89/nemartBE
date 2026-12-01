<?php

namespace App\Notifications;

/** Operational alert for staff inboxes (new paid order, RFQ, support case, low stock, compliance queue). */
class StaffAlert extends NemartNotification
{
    public function __construct(public string $title, public string $body, public string $url, public string $kind = 'staff')
    {
        parent::__construct();
    }

    protected function sendsMail(): bool
    {
        return (bool) config('nemart.staff_alert_emails', false);
    }

    protected function content(object $notifiable): array
    {
        return ['title' => $this->title, 'body' => $this->body, 'url' => $this->url, 'kind' => $this->kind];
    }
}
