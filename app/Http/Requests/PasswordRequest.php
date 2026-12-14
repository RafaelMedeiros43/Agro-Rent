<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * Mudar a própria palavra-passe: pede a atual, para quem pegue numa sessão aberta não a conseguir mudar.
 */
class PasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // current_password: confirma com o hash guardado do utilizador autenticado
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }

    public function attributes(): array
    {
        return [
            'current_password' => 'palavra-passe atual',
            'password' => 'nova palavra-passe',
        ];
    }
}
