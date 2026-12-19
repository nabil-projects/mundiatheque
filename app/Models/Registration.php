<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Registration extends Model
{
    // Le statut est gere par ActivityService.
    protected $guarded = [];

    // Date d'entree dans la file d'attente.
    protected function casts(): array
    {
        return ['queued_at' => 'datetime'];
    }

    // Activite concernee par l'inscription.
    public function activity()
    {
        return $this->belongsTo(Activity::class);
    }

    // Utilisateur inscrit.
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
