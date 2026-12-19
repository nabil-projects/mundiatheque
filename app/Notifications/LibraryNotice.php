<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class LibraryNotice extends Notification
{
    // Message reutilisable pour les notifications de la bibliotheque.
    public function __construct(public string $message) {}

    // Les notifications sont stockees dans la base de donnees.
    public function via($notifiable): array
    {
        return ['database'];
    }

    // Structure persistante visible dans l'espace notifications.
    public function toArray($notifiable): array
    {
        return ['message' => $this->message];
    }
}
