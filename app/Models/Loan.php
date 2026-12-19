<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Loan extends Model
{
    // Les statuts sont deduits de returned_at et des dates d'emprunt.
    protected $guarded = [];

    // Convertit les dates en objets Carbon.
    protected function casts(): array
    {
        return ['borrowed_at' => 'datetime', 'due_at' => 'datetime', 'returned_at' => 'datetime'];
    }

    // Exemplaire emprunte.
    public function copy()
    {
        return $this->belongsTo(Copy::class);
    }

    // Lecteur ayant effectue l'emprunt.
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
