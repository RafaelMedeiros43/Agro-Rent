<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Filtros do catálogo público (RF09). Todos opcionais; as datas vêm sempre as duas ou nenhuma.
 * Também é usado pela API de máquinas (tarefa B6).
 */
class CatalogFilterRequest extends FormRequest
{
    // Se os filtros forem inválidos, volta ao catálogo sem filtros e mostra os erros
    protected $redirectRoute = 'catalog.index';

    // O catálogo é público
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // "maquinas" ou "acessorios" (botões da navbar); vazio = tudo
            'group' => ['nullable', 'in:maquinas,acessorios'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'brand' => ['nullable', 'string', 'max:100'],
            'equipment_model_id' => ['nullable', 'integer', 'exists:equipment_models,id'],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            // Só se compara com o mínimo quando o mínimo foi preenchido
            'max_price' => array_merge(['nullable', 'numeric', 'min:0'], $this->filled('min_price') ? ['gte:min_price'] : []),
            'start_date' => ['nullable', 'required_with:end_date', 'date', 'after_or_equal:today'],
            'end_date' => ['nullable', 'required_with:start_date', 'date', 'after_or_equal:start_date'],
        ];
    }

    // Nomes dos campos nas mensagens de erro
    public function attributes(): array
    {
        return [
            'group' => 'tipo',
            'category_id' => 'categoria',
            'brand' => 'marca',
            'equipment_model_id' => 'modelo',
            'location_id' => 'localização',
            'min_price' => 'preço mínimo',
            'max_price' => 'preço máximo',
            'start_date' => 'data de início',
            'end_date' => 'data de fim',
        ];
    }

    public function messages(): array
    {
        return [
            'start_date.after_or_equal' => 'A data de início não pode ser no passado.',
            'end_date.after_or_equal' => 'A data de fim tem de ser igual ou posterior à data de início.',
            'max_price.gte' => 'O preço máximo tem de ser maior ou igual ao preço mínimo.',
        ];
    }
}
