<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    // Les categories sont gerees depuis les donnees de catalogue.
    protected $guarded = [];

    // Livres appartenant a cette categorie.
    public function books()
    {
        return $this->hasMany(Book::class);
    }
}
