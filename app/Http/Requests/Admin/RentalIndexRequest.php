<?php

namespace App\Http\Requests\Admin;

use App\Enums\RentalStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RentalIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(RentalStatus::class)],
            'overdue' => ['nullable', 'boolean'],
            'search' => ['nullable', 'string', 'max:120'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.enum' => 'O estado selecionado é inválido.',
            'overdue.boolean' => 'O filtro de atrasos é inválido.',
            'search.string' => 'A pesquisa tem de ser texto.',
            'search.max' => 'A pesquisa não pode exceder 120 caracteres.',
        ];
    }
}
