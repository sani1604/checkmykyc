<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\URL;

class BrandedPasswordReset extends ResetPassword implements ShouldQueue
{
    use Queueable;
    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Reset your CheckYourKYC password')
            ->markdown('mail.password-reset', [
                'name' => $notifiable->name,
                'url' => URL::route('password.reset', [
                    'token' => $this->token,
                    'email' => $notifiable->getEmailForPasswordReset(),
                ]),
            ]);
    }
}
