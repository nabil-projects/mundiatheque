<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    protected $guarded = [];

    public function reservations()
    {
        return $this->hasMany(RoomReservation::class);
    }
}
