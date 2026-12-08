<?php

namespace App\Notifications;

use App\Models\Organisation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WelcomeNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Organisation $organisation)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Welcome to CheckYourKYC — your trial is active')
            ->markdown('mail.welcome', [
                'name' => $notifiable->name,
                'organisation' => $this->organisation->name,
            ]);
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'welcome',
            'message' => "Welcome! Your trial wallet has been credited with ₹500 (100 checks / 30 days).",
        ];
    }
}
