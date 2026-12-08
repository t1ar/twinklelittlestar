<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SecurityAlertMailNotification extends Notification
{
    public function __construct(
        private readonly string $subjectLine,
        private readonly string $title,
        private readonly string $body,
        private readonly string $actionUrl,
        private readonly string $actionText = 'Review Account',
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->subjectLine)
            ->greeting("Security Alert: {$this->title}")
            ->line($this->body)
            ->action($this->actionText, url($this->actionUrl))
            ->line('If you did not perform this action, please reset your password immediately.');
    }
}
