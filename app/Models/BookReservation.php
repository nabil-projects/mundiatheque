<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookReservation extends Model
{
    // Les statuts sont geres par CirculationService.
    protected $guarded = [];

    protected $attributes = ['status' => 'waiting'];

    // Convertit automatiquement la date limite de retrait.
    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    // Livre reserve.
    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    // Exemplaire attribue a une reservation prete.
    public function copy()
    {
        return $this->belongsTo(Copy::class);
    }

    // Utilisateur ayant place la reservation.
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Position courante dans la file d'attente active.
    public function getPositionAttribute()
    {
        return $this->status === 'waiting'
            ? self::where('book_id', $this->book_id)->where('status', 'waiting')->whereRelation('user', 'active', true)->where('id', '<=', $this->id)->count()
            : null;
    }
}
