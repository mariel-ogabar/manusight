<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
/** use Illuminate\Contracts\Queue\ShouldQueue; */
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ManuscriptNotification extends Notification /** implements ShouldQueue */
{
    use Queueable;

    public string $message;
    public string $url;
    public string $actionLabel;

    // actionLabel defaults to 'View Manuscript' so every existing call
    // site across the app (manuscript notifications) keeps working
    // unchanged. New call sites — e.g. publication issue notifications —
    // pass their own label instead of the manuscript-specific default.
    public function __construct(string $message, string $url, string $actionLabel = 'View Manuscript')
    {
        $this->message = $message;
        $this->url = $url;
        $this->actionLabel = $actionLabel;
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
                    ->subject('ManuSight Notification Update')
                    ->line($this->message)
                    ->action($this->actionLabel, $this->url)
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