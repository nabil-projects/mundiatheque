<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookReservation extends Model
{
    protected $guarded = [];

    protected $attributes = ['status' => 'waiting'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    public function copy()
    {
        return $this->belongsTo(Copy::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getPositionAttribute()
    {
        return $this->status === 'waiting'
            ? self::where('book_id', $this->book_id)->where('status', 'waiting')->whereRelation('user', 'active', true)->where('id', '<=', $this->id)->count()
            : null;
    }
}
