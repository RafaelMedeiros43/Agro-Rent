<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Entrar e sair (RF01). Vem do Laravel Breeze.
 */
class AuthenticatedSessionController extends Controller
{
    // Formulário de login
    public function create(): View
    {
        return view('auth.login');
    }

    // Valida as credenciais e inicia a sessão
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        // Novo id de sessão depois do login (evita "session fixation")
        $request->session()->regenerate();

        // Volta à página que tentou abrir antes do login, ou ao dashboard
        return redirect()->intended(route('dashboard'));
    }

    // Termina a sessão
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
