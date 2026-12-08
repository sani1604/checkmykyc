<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SupportTicketNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $subject,
        public string $body,
        public int $fromUserId,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'message' => "Support ticket: {$this->subject}",
            'subject' => $this->subject,
            'body' => $this->body,
            'from_user_id' => $this->fromUserId,
            'url' => '/admin/notifications',
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Support ticket: '.$this->subject)
            ->line($this->body);
    }
}
