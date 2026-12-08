<?php

namespace App\Notifications;

use App\Models\ApiKey;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ApiKeyCreatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public ApiKey $apiKey)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('New API key created — '.$this->apiKey->name)
            ->markdown('mail.api-key-created', [
                'name' => $notifiable->name,
                'key' => $this->apiKey,
            ]);
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'api_key_created',
            'message' => "API key \"{$this->apiKey->name}\" ({$this->apiKey->type->value}) was created.",
            'api_key_id' => $this->apiKey->id,
        ];
    }
}
