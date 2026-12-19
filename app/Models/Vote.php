<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vote extends Model
{
    // Un vote est associe a une proposition et a son auteur.
    protected $guarded = [];

    // Proposition concernee par le vote.
    public function activity()
    {
        return $this->belongsTo(Activity::class);
    }
}
