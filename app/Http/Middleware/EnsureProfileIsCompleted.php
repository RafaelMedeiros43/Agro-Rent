<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Obriga a ter morada, telefone e NIF preenchidos antes de usar a área reservada.
 */
class EnsureProfileIsCompleted
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && ! $request->user()->hasCompletedProfile()) {
            // shortcut: volta à página inicial; no A3 passa a ir para o formulário do perfil
            return redirect()->route('home')
                ->with('error', 'Complete o seu perfil (morada, telefone e NIF) antes de continuar.');
        }

        return $next($request);
    }
}
