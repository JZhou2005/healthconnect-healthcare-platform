<?php

namespace App\Notifications;

use App\Notifications\Channels\HealthConnectDatabaseChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class DashboardNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $title,
        public readonly string $message,
        public readonly string $notificationType = 'system_announcement',
    ) {}

    public function via(object $notifiable): array
    {
        return [HealthConnectDatabaseChannel::class];
    }

    public function toHealthConnect(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'type' => $this->notificationType,
        ];
    }
}
