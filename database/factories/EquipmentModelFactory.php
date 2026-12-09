<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\EquipmentModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EquipmentModel>
 */
class EquipmentModelFactory extends Factory
{
    public function definition(): array
    {
        return [
            // Cria a categoria automaticamente, se não for dada com ->for($categoria)
            'category_id' => Category::factory(),
            'brand' => fake()->randomElement(['John Deere', 'New Holland', 'Kubota', 'Fendt', 'Claas', 'Massey Ferguson']),
            // O par (marca, modelo) é único, por isso o nome do modelo é único
            'model_name' => fake()->unique()->bothify('??-####'),
        ];
    }
}
