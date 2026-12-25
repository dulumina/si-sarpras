<?php

namespace App\Notifications\Sarpras;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

abstract class SarprasNotification extends Notification
{
    /**
     * Create a new notification instance.
     *
     * @param  array<string, mixed>  $context
     */
    public function __construct(
        public string $message,
        public string $url,
        public string $type,
        public array $context = [],
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $channels = config('sarpras.notification_channels');

        if ($channels === null) {
            // Backward compat with previous config key.
            return config('sarpras.notify_email') && ! empty($notifiable->email)
                ? ['database', 'mail']
                : ['database'];
        }

        if (is_string($channels)) {
            $channels = array_filter(array_map('trim', explode(',', $channels)));
        }

        return array_values(array_unique($channels ?: ['database']));
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Notifikasi SI-Sarpras')
            ->line($this->message)
            ->action('Lihat detail', url($this->url));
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
            'type' => $this->type,
            ...$this->context,
        ];
    }
}
