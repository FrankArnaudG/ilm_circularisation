<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bloque l'accès à l'application pour un compte authentifié mais désactivé
 * (nouvelle inscription en attente de validation par un administrateur, ou
 * compte désactivé entre-temps) — redirige vers la page d'attente plutôt que
 * de laisser passer la requête, quelle que soit la route visée.
 */
class EnsureAccountIsActive
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->active && ! $request->routeIs('account.pending') && ! $request->routeIs('logout')) {
            return redirect()->route('account.pending');
        }

        return $next($request);
    }
}
