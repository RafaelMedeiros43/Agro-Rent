<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRentalDatesRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ];
    }

    public function messages(): array
    {
        return [
            'start_date.required' => 'A data de início é obrigatória.',
            'start_date.date' => 'A data de início é inválida.',
            'start_date.after_or_equal' => 'A data de início não pode ser anterior a hoje.',
            'end_date.required' => 'A data de fim é obrigatória.',
            'end_date.date' => 'A data de fim é inválida.',
            'end_date.after_or_equal' => 'A data de fim tem de ser igual ou posterior à data de início.',
        ];
    }

    public function attributes(): array
    {
        return [
            'start_date' => 'data de início',
            'end_date' => 'data de fim',
        ];
    }
}
