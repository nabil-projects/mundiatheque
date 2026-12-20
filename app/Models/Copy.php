<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Copy extends Model
{
    // Un exemplaire est toujours rattache a un livre.
    protected $guarded = [];

    // Retrouve la fiche du catalogue à laquelle l'exemplaire est rattaché par book_id.
    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    // Retrouve les prêts en cours et terminés dont la clé copy_id désigne cet exemplaire.
    public function loans()
    {
        return $this->hasMany(Loan::class);
    }
}
