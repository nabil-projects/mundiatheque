<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    // Valeurs par defaut d'un nouveau compte lecteur actif.
    protected $attributes = ['active' => true, 'role' => 'lecteur', 'first_name' => ''];

    use HasFactory,Notifiable;

    // Champs autorises lors de l'inscription publique.
    protected $fillable = ['name', 'first_name', 'email', 'password'];

    // Champs qui ne doivent jamais etre exposes dans une reponse.
    protected $hidden = ['password', 'remember_token'];

    // Convertit les dates, le statut actif et chiffre automatiquement le mot de passe.
    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'active' => 'boolean'];
    }

    // Indique si l'utilisateur peut acceder a l'administration.
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    // Emprunts historiques de l'utilisateur.
    public function loans()
    {
        return $this->hasMany(Loan::class);
    }
}
