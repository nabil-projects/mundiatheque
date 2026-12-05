<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Activity extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['vote_deadline' => 'datetime', 'starts_at' => 'datetime', 'ends_at' => 'datetime', 'registration_open' => 'boolean'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function votes()
    {
        return $this->hasMany(Vote::class);
    }

    public function registrations()
    {
        return $this->hasMany(Registration::class);
    }

    public function getPlacesAttribute()
    {
        return max(0, $this->capacity - $this->registrations()->where('status', 'confirmed')->count());
    }
}
