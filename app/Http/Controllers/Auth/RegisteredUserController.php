<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Auto-registo de clientes (RF03). Vem do Laravel Breeze, com morada, telefone e NIF.
 */
class RegisteredUserController extends Controller
{
    // Formulário de registo
    public function create(): View
    {
        return view('auth.register');
    }

    // Cria o utilizador como cliente e inicia logo a sessão
    public function store(RegisterRequest $request): RedirectResponse
    {
        $user = User::create([
            ...$request->safe()->only(['name', 'email', 'address', 'phone', 'nif', 'password']),
            // O papel é sempre cliente: nunca vem do formulário
            'role_id' => Role::firstOrCreate(['name' => Role::CLIENTE])->id,
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect()->route('home')->with('success', 'Conta criada com sucesso. Bem-vindo à AgroRent!');
    }
}
