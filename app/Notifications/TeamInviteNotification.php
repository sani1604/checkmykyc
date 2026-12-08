<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TeamInviteNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $organisationName,
        public string $tempPassword,
        public string $role,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("You're invited to {$this->organisationName} on CheckYourKYC")
            ->greeting("Hello {$notifiable->name},")
            ->line("You've been added to **{$this->organisationName}** on CheckYourKYC as **{$this->role}**.")
            ->line('Sign in with your email and this temporary password:')
            ->line('`'.$this->tempPassword.'`')
            ->line('Change it from Account Settings after your first sign-in.')
            ->action('Sign in', config('app.url').'/login');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'team_invite',
            'message' => "You've been invited to {$this->organisationName} as {$this->role}.",
            'url' => '/login',
        ];
    }
}
