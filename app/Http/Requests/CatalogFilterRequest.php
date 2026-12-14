<?php

namespace App\Http\Requests;

use App\Models\Location;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Filtros do catálogo público (RF09). Todos opcionais; as datas vêm sempre as duas ou nenhuma.
 * Também é usado pela API de máquinas (tarefa B6).
 */
class CatalogFilterRequest extends FormRequest
{
    /**
     * Se algum filtro for inválido, volta ao catálogo com os filtros que estavam certos.
     * O que o utilizador escreveu fica em old() e o erro aparece junto ao campo.
     * As datas saem sempre as duas juntas (uma sem a outra também seria inválida).
     */
    protected function getRedirectUrl(): string
    {
        $invalid = array_keys($this->validator->errors()->messages());

        if (array_intersect($invalid, ['start_date', 'end_date'])) {
            $invalid = array_merge($invalid, ['start_date', 'end_date']);
        }

        return route('catalog.index', $this->except(array_merge($invalid, ['page'])));
    }

    // O catálogo é público
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // "maquinas" ou "acessorios" (abas do catálogo); vazio = tudo. category_id é uma subcategoria do grupo
            'group' => ['nullable', 'in:maquinas,acessorios'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'brand' => ['nullable', 'string', 'max:100'],
            'equipment_model_id' => ['nullable', 'integer', 'exists:equipment_models,id'],
            // Ilha inteira (ex.: "São Miguel") ou uma localização concreta
            'island' => ['nullable', 'in:'.implode(',', array_unique(Location::ISLANDS))],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            // Só se compara com o mínimo quando o mínimo foi preenchido
            'max_price' => array_merge(['nullable', 'numeric', 'min:0'], $this->filled('min_price') ? ['gte:min_price'] : []),
            'start_date' => ['nullable', 'required_with:end_date', 'date', 'after_or_equal:today'],
            'end_date' => ['nullable', 'required_with:start_date', 'date', 'after_or_equal:start_date'],
            // Ordem da lista: preço mais baixo ou mais alto primeiro
            'sort' => ['nullable', 'in:preco,preco_desc'],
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
            'island' => 'ilha',
            'location_id' => 'localização',
            'min_price' => 'preço mínimo',
            'max_price' => 'preço máximo',
            'start_date' => 'data de início',
            'end_date' => 'data de fim',
            'sort' => 'ordem',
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
