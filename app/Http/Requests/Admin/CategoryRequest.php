<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validação de criar/editar uma categoria (RF06). Só o admin chega aqui (middleware role:admin).
 */
class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Único, ignorando a própria categoria quando se está a editar
            'type' => ['required', 'string', 'max:100', Rule::unique('categories', 'type')->ignore($this->route('category'))],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'type' => 'nome da categoria',
            'description' => 'descrição',
        ];
    }
}
