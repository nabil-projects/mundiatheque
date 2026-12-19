<?php

namespace App\Http\Middleware;

use Closure;

class EnsureAdmin
{
    // Reserve les routes d'administration aux utilisateurs ayant le role admin.
    public function handle($request, Closure $next)
    {
        abort_unless($request->user()?->isAdmin(), 403);

        // Autorise la requete apres verification du role.
        return $next($request);
    }
}
