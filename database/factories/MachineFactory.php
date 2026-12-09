<?php

namespace Database\Factories;

use App\Enums\MachineStatus;
use App\Models\EquipmentModel;
use App\Models\Location;
use App\Models\Machine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Machine>
 */
class MachineFactory extends Factory
{
    public function definition(): array
    {
        return [
            // Cria sozinha o modelo (e a categoria dele) e a localização
            'equipment_model_id' => EquipmentModel::factory(),
            'location_id' => Location::factory(),
            // Matrícula no formato AA-00-AA, única
            'license_plate' => strtoupper(fake()->unique()->bothify('??-##-??')),
            'status' => MachineStatus::Disponivel,
            'image_paths' => [],
            'daily_price' => fake()->randomFloat(2, 40, 600),
        ];
    }

    // Uso: Machine::factory()->status(MachineStatus::Indisponivel)->create()
    public function status(MachineStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }
}
