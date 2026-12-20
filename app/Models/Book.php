<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Book extends Model
{
    // Les donnees sont controlees par BookController avant sauvegarde.
    protected $guarded = [];

    // Relation Eloquent : le titre appartient à la catégorie référencée par category_id.
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    // Relation un-à-plusieurs : chaque exemplaire physique référence ce titre par book_id.
    public function copies()
    {
        return $this->hasMany(Copy::class);
    }

    // Retrouve les réservations du titre, y compris celles qui font partie de son historique.
    public function reservations()
    {
        return $this->hasMany(BookReservation::class);
    }

    // Accesseur Eloquent : lire $book->available calcule le nombre d'exemplaires disponibles.
    public function getAvailableAttribute()
    {
        return $this->copies()->where('status', 'available')->count();
    }
}
