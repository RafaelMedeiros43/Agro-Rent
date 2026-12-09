<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validação de criar/editar uma manutenção (RF19).
 * O conflito com alugueres é verificado depois, no MaintenanceService.
 */
class MaintenanceLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:255'],
            'cost' => ['required', 'numeric', 'min:0', 'max:99999999'],
        ];
    }

    public function attributes(): array
    {
        return [
            'start_date' => 'data de início',
            'end_date' => 'data de fim',
            'reason' => 'motivo',
            'cost' => 'custo',
        ];
    }

    public function messages(): array
    {
        return [
            'end_date.after_or_equal' => 'A data de fim tem de ser igual ou posterior à data de início.',
        ];
    }
}
