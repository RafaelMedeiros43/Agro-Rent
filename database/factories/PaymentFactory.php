<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'issue_date' => today(),
            'total_amount' => 0, // o total real é calculado a partir dos alugueres
            'status' => PaymentStatus::Pendente,
            'description' => 'Pedido de 1 máquina(s)',
        ];
    }

    public function status(PaymentStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }
}
