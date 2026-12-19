<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Book extends Model
{
    // Les donnees sont controlees par BookController avant sauvegarde.
    protected $guarded = [];

    // Categorie bibliographique du livre.
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    // Exemplaires physiques rattaches au livre.
    public function copies()
    {
        return $this->hasMany(Copy::class);
    }

    // Reservations faites sur ce livre.
    public function reservations()
    {
        return $this->hasMany(BookReservation::class);
    }

    // Nombre d'exemplaires actuellement disponibles.
    public function getAvailableAttribute()
    {
        return $this->copies()->where('status', 'available')->count();
    }
}
