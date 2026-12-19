<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoomReservation extends Model
{
    // Le statut est controle par RoomService.
    protected $guarded = [];

    // Convertit automatiquement les horaires de reservation.
    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    // Salle reservee.
    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    // Utilisateur a l'origine de la demande.
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Evenement lie, quand la reservation est creee automatiquement.
    public function activity()
    {
        return $this->belongsTo(Activity::class);
    }
}
