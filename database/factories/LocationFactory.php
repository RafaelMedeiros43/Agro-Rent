<?php

namespace Database\Factories;

use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    public function definition(): array
    {
        return [
            // O nome é único na BD. Não se usa city(): o Faker pt gera cidades reais (ex.: "Horta") e chocava
            // com as localizações que os testes criam com nome fixo, dando erro de nome repetido de vez em quando.
            'name' => 'Localidade '.fake()->unique()->numberBetween(1, 999999),
        ];
    }
}
