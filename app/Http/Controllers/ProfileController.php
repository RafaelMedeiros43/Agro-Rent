<?php

namespace App\Http\Controllers;

use App\Http\Requests\PasswordRequest;
use App\Http\Requests\ProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Perfil do utilizador autenticado (RF05): ver, editar e mudar a palavra-passe.
 * Mexe sempre em $request->user(): não há id na URL, por isso ninguém mexe no perfil de outro.
 */
class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user()->load('role');

        return view('profile.show', compact('user'));
    }

    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('profile.edit', compact('user'));
    }

    public function update(ProfileRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        // Se veio do middleware profile.completed, volta à página que tinha pedido
        return redirect()->intended(route('profile.show'))->with('success', 'Perfil atualizado.');
    }

    public function updatePassword(PasswordRequest $request): RedirectResponse
    {
        // O cast "hashed" do User cifra a nova palavra-passe
        $request->user()->update(['password' => $request->validated('password')]);

        return redirect()->route('profile.show')->with('success', 'Palavra-passe alterada.');
    }
}
