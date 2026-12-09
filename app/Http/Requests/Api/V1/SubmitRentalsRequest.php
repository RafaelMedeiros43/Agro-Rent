<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class SubmitRentalsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['required', 'array:machine_id,start_date,end_date'],
            'items.*.machine_id' => ['required', 'integer', 'exists:machines,id'],
            'items.*.start_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'items.*.end_date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:items.*.start_date',
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'items.*.machine_id' => 'máquina',
            'items.*.start_date' => 'data de início',
            'items.*.end_date' => 'data de fim',
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Indique pelo menos um aluguer.',
            'items.array' => 'Os alugueres têm de ser enviados numa lista.',
            'items.min' => 'Indique pelo menos um aluguer.',
            'items.*.array' => 'Cada aluguer tem de conter máquina e datas.',
            'items.*.machine_id.required' => 'A máquina é obrigatória.',
            'items.*.machine_id.integer' => 'A máquina indicada é inválida.',
            'items.*.machine_id.exists' => 'A máquina selecionada não existe.',
            'items.*.start_date.required' => 'A data de início é obrigatória.',
            'items.*.start_date.date_format' => 'A data de início tem de estar no formato AAAA-MM-DD.',
            'items.*.start_date.after_or_equal' => 'A data de início não pode ser anterior a hoje.',
            'items.*.end_date.required' => 'A data de fim é obrigatória.',
            'items.*.end_date.date_format' => 'A data de fim tem de estar no formato AAAA-MM-DD.',
            'items.*.end_date.after_or_equal' => 'A data de fim tem de ser igual ou posterior à data de início.',
        ];
    }
}
