<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AddToCartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'machine_id' => ['required', 'integer', 'exists:machines,id'],
            'start_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ];
    }

    public function attributes(): array
    {
        return [
            'machine_id' => 'máquina',
            'start_date' => 'data de início',
            'end_date' => 'data de fim',
        ];
    }

    public function messages(): array
    {
        return [
            'start_date.after_or_equal' => 'A data de início não pode ser no passado.',
            'end_date.after_or_equal' => 'A data de fim tem de ser igual ou posterior à data de início.',
        ];
    }
}
