<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;

class EnsureActive
{
    // Bloque toute session appartenant a un compte desactive.
    public function handle($request, Closure $next)
    {
        if ($request->user() && ! $request->user()->active) {
            // On ferme proprement la session et on renouvelle le token CSRF.
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'Compte désactivé.']);
        }

        // Le compte est actif : la requete peut continuer vers le controller.
        return $next($request);
    }
}
