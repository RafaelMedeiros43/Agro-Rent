<?php

namespace App\Http\Requests\Admin;

use App\Models\Rental;
use Illuminate\Foundation\Http\FormRequest;

class ReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = ['required', 'date', 'before_or_equal:today'];
        $rental = $this->route('rental');

        if ($rental instanceof Rental) {
            $rules[] = 'after_or_equal:'.$rental->start_date->toDateString();
        }

        return ['actual_date_return' => $rules];
    }

    public function messages(): array
    {
        return [
            'actual_date_return.required' => 'A data de devolução é obrigatória.',
            'actual_date_return.date' => 'A data de devolução é inválida.',
            'actual_date_return.before_or_equal' => 'A data de devolução não pode ser futura.',
            'actual_date_return.after_or_equal' => 'A data de devolução não pode ser anterior ao início do aluguer.',
        ];
    }

    public function attributes(): array
    {
        return ['actual_date_return' => 'data de devolução'];
    }
}
