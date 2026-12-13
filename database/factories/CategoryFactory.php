<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            // O tipo é único na BD, por isso junta-se um número
            'type' => 'Categoria '.fake()->unique()->numberBetween(1, 99999),
            'description' => fake()->sentence(),
            'is_accessory' => false,
        ];
    }

    // Uso: Category::factory()->accessory()->create()
    public function accessory(): static
    {
        return $this->state(fn () => ['is_accessory' => true]);
    }
}
