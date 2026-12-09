<?php

namespace App\Http\Requests\Admin;

use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validação de criar/editar um modelo de equipamento (RF06).
 */
class EquipmentModelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'brand' => ['required', 'string', 'max:100'],
            // O par (marca, modelo) é único: o mesmo nome pode existir noutra marca
            'model_name' => [
                'required', 'string', 'max:100',
                Rule::unique('equipment_models', 'model_name')
                    ->where(fn (Builder $q) => $q->where('brand', $this->input('brand')))
                    ->ignore($this->route('equipment_model')),
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'category_id' => 'categoria',
            'brand' => 'marca',
            'model_name' => 'modelo',
        ];
    }

    public function messages(): array
    {
        return [
            'model_name.unique' => 'Já existe este modelo para esta marca.',
        ];
    }
}
