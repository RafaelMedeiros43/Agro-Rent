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

    // Uma checkbox desmarcada não é enviada pelo browser: nesse caso fica false
    protected function prepareForValidation(): void
    {
        $this->merge(['is_accessory' => $this->boolean('is_accessory')]);
    }

    public function rules(): array
    {
        return [
            // Único, ignorando a própria categoria quando se está a editar
            'type' => ['required', 'string', 'max:100', Rule::unique('categories', 'type')->ignore($this->route('category'))],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_accessory' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'type' => 'nome da categoria',
            'description' => 'descrição',
            'is_accessory' => 'acessório',
        ];
    }
}
