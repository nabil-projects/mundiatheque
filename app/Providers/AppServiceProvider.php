<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    // Aucun service particulier n'a besoin d'etre enregistre pour le moment.
    public function register(): void {}

    // Point reserve aux configurations globales executees au demarrage.
    public function boot(): void
    {
        RateLimiter::for('login', fn(Request $r) => Limit::perMinute(5)->by(strtolower($r->input('email', '')) . '|' . $r->ip()));
        View::share('statuses', ['unavailable' => 'Indisponible', 'available' => 'Disponible', 'loaned' => 'Emprunté', 'held' => 'Réservé', 'waiting' => 'En attente', 'ready' => 'Prête à être retirée', 'collected' => 'Retirée', 'expired' => 'Expirée', 'cancelled' => 'Annulée', 'pending' => 'En attente', 'confirmed' => 'Confirmée', 'rejected' => 'Refusée', 'active' => 'Active', 'maintenance' => 'Maintenance', 'open' => 'Vote ouvert', 'closed' => 'Vote clôturé', 'planned' => 'Planifié', 'full' => 'Complet', 'archived' => 'Archivée']);
    }
}
