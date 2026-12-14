<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * Auto-registo (RF03): nome, email, morada, telefone, NIF e palavra-passe.
 * O papel não vem do formulário: quem se regista é sempre cliente.
 */
class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'digits:9'],
            'nif' => ['required', 'digits:9', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nome',
            'address' => 'morada',
            'phone' => 'telefone',
            'nif' => 'NIF',
            'password' => 'palavra-passe',
        ];
    }
}
