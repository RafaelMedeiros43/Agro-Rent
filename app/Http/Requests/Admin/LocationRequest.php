<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validação de criar/editar uma localização (RF06).
 */
class LocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('locations', 'name')->ignore($this->route('location'))],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nome da localização',
        ];
    }
}
