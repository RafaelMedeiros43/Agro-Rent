<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Obriga a ter morada, telefone e NIF preenchidos antes de usar a área reservada.
 * Quem não tem vai para o formulário do perfil e, depois de gravar, volta à página que pediu.
 */
class EnsureProfileIsCompleted
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && ! $request->user()->hasCompletedProfile()) {
            // guest(): guarda a página pedida, para o ProfileController@update voltar lá com intended()
            return redirect()->guest(route('profile.edit'));
        }

        return $next($request);
    }
}
