<?php

namespace App\Notifications;

use App\Enums\AlertPriority;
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

    // Optional alert metadata (Phase 4). A plain notification leaves these
    // null and behaves exactly as before: database + mail.
    public ?AlertPriority $priority;
    public ?int $alertId;
    public ?string $icon;

    // actionLabel defaults to 'View Manuscript' so every existing call
    // site across the app (manuscript notifications) keeps working
    // unchanged. New call sites — e.g. publication issue notifications —
    // pass their own label instead of the manuscript-specific default.
    public function __construct(
        string $message,
        string $url,
        string $actionLabel = 'View Manuscript',
        ?AlertPriority $priority = null,
        ?int $alertId = null,
        ?string $icon = null,
    ) {
        $this->message = $message;
        $this->url = $url;
        $this->actionLabel = $actionLabel;
        $this->priority = $priority;
        $this->alertId = $alertId;
        $this->icon = $icon;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        // Alerts pick their channels from the priority (INFO is in-app only)
        // so an hourly monitor cannot flood inboxes. No priority = legacy behaviour.
        return $this->priority ? $this->priority->channels() : ['database', 'mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
                    ->subject($this->priority ? 'ManuSight ' . $this->priority->label() . ' alert' : 'ManuSight Notification Update')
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
        $data = [
            'message' => $this->message,
            'url' => $this->url,
        ];

        if ($this->alertId !== null) {
            $data['alert_id'] = $this->alertId;
        }
        if ($this->priority) {
            $data['priority'] = $this->priority->value;
        }
        if ($this->icon) {
            $data['icon'] = $this->icon;
        }

        return $data;
    }
}