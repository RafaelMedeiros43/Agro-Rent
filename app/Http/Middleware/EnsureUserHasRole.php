<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Só deixa passar utilizadores com um dos papéis indicados (RNF02).
 * Uso nas rotas: ->middleware('role:admin') ou ->middleware('role:admin,cliente').
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        abort_unless(in_array($request->user()?->role?->name, $roles, true), 403);

        return $next($request);
    }
}
