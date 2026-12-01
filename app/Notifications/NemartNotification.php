<?php

namespace App\Notifications;

use App\Notifications\Channels\FcmChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Base for customer/staff notifications: one definition rendered to the
 * in-app inbox (database), email and push. Queued and sent only after the
 * surrounding DB transaction commits.
 */
abstract class NemartNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct()
    {
        $this->afterCommit();
    }

    /** @return array{title: string, body: string, url: string, kind: string, data?: array} */
    abstract protected function content(object $notifiable): array;

    /** Override to skip email for low-value alerts. */
    protected function sendsMail(): bool
    {
        return true;
    }

    public function via(object $notifiable): array
    {
        if ($notifiable instanceof AnonymousNotifiable) {
            return ['mail'];
        }

        return array_values(array_filter([
            'database',
            $this->sendsMail() ? 'mail' : null,
            FcmChannel::class,
        ]));
    }

    public function toArray(object $notifiable): array
    {
        $c = $this->content($notifiable);

        return ['title' => $c['title'], 'body' => $c['body'], 'url' => $c['url'], 'kind' => $c['kind'], ...($c['data'] ?? [])];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $c = $this->content($notifiable);

        return (new MailMessage)
            ->subject($c['title'].' — NEMART')
            ->greeting('Hello'.(isset($notifiable->name) ? ' '.explode(' ', $notifiable->name)[0] : '').',')
            ->line($c['body'])
            ->action('View details', $c['url'])
            ->salutation('— NEMART by NEMTEK SOLUTIONS LTD');
    }

    /** @return array{title: string, body: string, data: array} */
    public function toPush(object $notifiable): array
    {
        $c = $this->content($notifiable);

        return ['title' => $c['title'], 'body' => $c['body'], 'data' => ['kind' => $c['kind'], 'url' => $c['url'], ...($c['data'] ?? [])]];
    }
}
