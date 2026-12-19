<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    // Informations et capacite de la salle.
    protected $guarded = [];

    // Reservations planifiees dans cette salle.
    public function reservations()
    {
        return $this->hasMany(RoomReservation::class);
    }
}
