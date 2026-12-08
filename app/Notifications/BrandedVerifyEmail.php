<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Notifications\Messages\MailMessage;

class BrandedVerifyEmail extends VerifyEmail implements ShouldQueue
{
    use Queueable;
    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Verify your email — CheckYourKYC')
            ->markdown('mail.verify-email', [
                'name' => $notifiable->name,
                'url' => $this->verificationUrl($notifiable),
            ]);
    }

    protected function verificationUrl($notifiable): string
    {
        return parent::verificationUrl($notifiable);
    }
}
