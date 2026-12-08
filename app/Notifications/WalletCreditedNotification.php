<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WalletCreditedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public float $amount,
        public float $balanceAfter,
        public ?string $note = null,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Wallet credited — ₹'.number_format($this->amount, 2))
            ->markdown('mail.wallet-credited', [
                'name' => $notifiable->name,
                'amount' => $this->amount,
                'balance' => $this->balanceAfter,
                'note' => $this->note,
            ]);
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'wallet_credited',
            'message' => 'Your wallet was credited with ₹'.number_format($this->amount, 2).'.',
            'balance' => $this->balanceAfter,
        ];
    }
}
