<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Activity extends Model
{
    // On laisse les champs ouverts car les donnees sont deja validees par les controllers.
    protected $guarded = [];

    protected function casts(): array
    {
        // Conversion automatique des dates et du statut d'inscription.
        return ['vote_deadline' => 'datetime', 'starts_at' => 'datetime', 'ends_at' => 'datetime', 'registration_open' => 'boolean'];
    }

    // Utilisateur qui a cree la proposition ou l'evenement.
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Salle associee a l'evenement, si une salle a ete choisie.
    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    // Votes recus par une proposition.
    public function votes()
    {
        return $this->hasMany(Vote::class);
    }

    // Inscriptions des utilisateurs a l'evenement.
    public function registrations()
    {
        return $this->hasMany(Registration::class);
    }

    // Calcule le nombre de places encore disponibles.
    public function getPlacesAttribute()
    {
        return max(0, $this->capacity - $this->registrations()->where('status', 'confirmed')->count());
    }
}
