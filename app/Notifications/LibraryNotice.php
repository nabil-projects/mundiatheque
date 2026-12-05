<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class LibraryNotice extends Notification
{
    public function __construct(public string $message) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return ['message' => $this->message];
    }
}
