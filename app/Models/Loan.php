<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Loan extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['borrowed_at' => 'datetime', 'due_at' => 'datetime', 'returned_at' => 'datetime'];
    }

    public function copy()
    {
        return $this->belongsTo(Copy::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
