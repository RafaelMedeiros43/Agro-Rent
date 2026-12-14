<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Página "Token da API" (RF21): o utilizador gera o token para usar a API (Sanctum).
 * Cada utilizador tem no máximo um token; gerar outro apaga o anterior.
 */
class ApiTokenController extends Controller
{
    public function show(Request $request): View
    {
        // O token em texto só existe no pedido em que foi criado (vem na sessão uma única vez)
        $current = $request->user()->tokens()->latest()->first();

        return view('api-token.show', compact('current'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        // Um só token por utilizador: o antigo deixa de funcionar
        $user->tokens()->delete();
        $token = $user->createToken('agrorent-web')->plainTextToken;

        return redirect()->route('api-token.show')->with('token', $token);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->user()->tokens()->delete();

        return redirect()->route('api-token.show')->with('success', 'Token revogado. Deixou de funcionar na API.');
    }
}
