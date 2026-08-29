<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
/** use Illuminate\Contracts\Queue\ShouldQueue; */
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Fired on journal_staff roster changes (add/remove), for both the
 * affected user and — when a Publication Director acts on an EIC's
 * behalf — the journal's EIC.
 *
 * Deliberately separate from ManuscriptNotification: that class hardcodes
 * a "View Manuscript" mail button, which would be misleading here since
 * roster events link to the journal's staff page, not a manuscript.
 */
class JournalStaffNotification extends Notification /** implements ShouldQueue */
{
    use Queueable;

    public string $message;
    public string $url;
    public string $actionText;

    public function __construct(string $message, string $url, string $actionText = 'View Journal Staff')
    {
        $this->message = $message;
        $this->url = $url;
        $this->actionText = $actionText;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
                    ->subject('ManuSight Journal Staff Update')
                    ->line($this->message)
                    ->action($this->actionText, $this->url)
                    ->line('Thank you for using ManuSight!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'message' => $this->message,
            'url' => $this->url,
        ];
    }
}