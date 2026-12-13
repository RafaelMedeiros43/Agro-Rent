<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Criar/editar um utilizador pelo admin (RF04). Usado na API e, no A4, no CRUD da web.
 * Morada, telefone e NIF podem ficar vazios: o utilizador completa-os quando entrar.
 */
class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // o acesso já é controlado pelo middleware role:admin
    }

    public function rules(): array
    {
        // Ao editar, o próprio email e NIF não contam como repetidos
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'role_id' => ['required', 'exists:roles,id'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'digits:9'],
            'nif' => ['nullable', 'digits:9', Rule::unique('users')->ignore($user)],
            // Obrigatória ao criar; ao editar, vazia = fica a mesma
            'password' => [$user ? 'nullable' : 'required', Password::defaults()],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nome',
            'role_id' => 'papel',
            'address' => 'morada',
            'phone' => 'telefone',
            'nif' => 'NIF',
            'password' => 'palavra-passe',
        ];
    }
}
