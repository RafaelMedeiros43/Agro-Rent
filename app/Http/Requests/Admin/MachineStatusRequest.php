<?php

namespace App\Http\Requests\Admin;

use App\Enums\MachineStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Mudança manual do estado de uma máquina (RF18).
 */
class MachineStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Só aceita disponivel, manutencao ou indisponivel
            'status' => ['required', Rule::enum(MachineStatus::class)],
        ];
    }

    public function attributes(): array
    {
        return ['status' => 'estado'];
    }
}
