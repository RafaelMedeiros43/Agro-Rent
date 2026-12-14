<?php

use App\Exceptions\BusinessRuleException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Nomes curtos para usar nas rotas: ->middleware(['auth', 'profile.completed', 'role:admin'])
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureUserHasRole::class,
            'profile.completed' => \App\Http\Middleware\EnsureProfileIsCompleted::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Na API (/api/...) os erros são sempre JSON, mesmo sem "Accept: application/json"
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());

        // 401: sem token ou token inválido
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Não autenticado.'], 401);
            }
        });

        // 403 e 404 com mensagem em pt (o 422 de validação já vem traduzido pelo Laravel)
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            $messages = [
                403 => 'Não tem permissão para esta operação.',
                404 => 'Recurso não encontrado.',
            ];

            if ($request->is('api/*') && isset($messages[$e->getStatusCode()])) {
                return response()->json(['message' => $messages[$e->getStatusCode()]], $e->getStatusCode());
            }
        });

        // Regra de negócio violada → 422 com a mensagem do serviço (na web, cada controller faz back()->with('error'))
        $exceptions->render(function (BusinessRuleException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => $e->getMessage()], 422);
            }
        });
    })->create();
