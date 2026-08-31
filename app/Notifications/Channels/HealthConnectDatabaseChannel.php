<?php

namespace App\Notifications\Channels;

use App\Models\SystemNotification;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class HealthConnectDatabaseChannel
{
    public function send(object $notifiable, Notification $notification): SystemNotification
    {
        $data = $notification->toHealthConnect($notifiable);

        return SystemNotification::create([
            'user_id' => $notifiable->getKey(),
            'title' => Str::limit($data['title'], 50, ''),
            'message' => Str::limit($data['message'], 200, ''),
            'type' => $data['type'],
            'status' => 'unread',
        ]);
    }
}
