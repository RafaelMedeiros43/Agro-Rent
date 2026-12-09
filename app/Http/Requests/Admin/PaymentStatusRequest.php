<?php

namespace App\Http\Requests\Admin;

use App\Enums\PaymentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => [
                'required',
                Rule::in([
                    PaymentStatus::Pendente->value,
                    PaymentStatus::Pago->value,
                    PaymentStatus::Falhado->value,
                ]),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'O estado do pagamento é obrigatório.',
            'status.in' => 'O estado selecionado é inválido.',
        ];
    }
}
