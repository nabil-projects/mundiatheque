<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    // Les categories sont gerees depuis les donnees de catalogue.
    protected $guarded = [];

    // Relation inverse de Book::category() : retrouve les titres classés dans cette catégorie.
    public function books()
    {
        return $this->hasMany(Book::class);
    }
}
