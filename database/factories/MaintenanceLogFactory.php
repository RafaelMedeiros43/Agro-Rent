<?php

namespace Database\Factories;

use App\Models\Machine;
use App\Models\MaintenanceLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaintenanceLog>
 */
class MaintenanceLogFactory extends Factory
{
    public function definition(): array
    {
        // Manutenção de 1 a 5 dias, a começar nos próximos 60 dias
        $start = now()->addDays(fake()->numberBetween(1, 60))->startOfDay();

        return [
            'machine_id' => Machine::factory(),
            'start_date' => $start->toDateString(),
            'end_date' => $start->copy()->addDays(fake()->numberBetween(0, 4))->toDateString(),
            'reason' => fake()->randomElement(['Revisão anual', 'Troca de óleo', 'Reparação de pneus', 'Inspeção']),
            'cost' => fake()->randomFloat(2, 50, 2000),
        ];
    }
}
