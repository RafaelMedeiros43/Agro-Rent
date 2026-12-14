<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Dados do próprio perfil (RF05). O papel não está aqui: o utilizador não o pode mudar.
 * Morada, telefone e NIF são obrigatórios: é assim que o perfil fica completo.
 */
class ProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // a rota já exige login e só mexe no próprio utilizador
    }

    public function rules(): array
    {
        // O próprio email e NIF não contam como repetidos
        $user = $this->user();

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'digits:9'],
            'nif' => ['required', 'digits:9', Rule::unique('users')->ignore($user)],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nome',
            'address' => 'morada',
            'phone' => 'telefone',
            'nif' => 'NIF',
        ];
    }
}
