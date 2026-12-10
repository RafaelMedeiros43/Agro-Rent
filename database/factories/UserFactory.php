<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Por omissão: cliente com perfil completo e sem conta Auth0 ligada.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'role_id' => fn () => $this->roleId(Role::CLIENTE),
            'auth0_id' => null,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'address' => fake()->streetAddress().', '.fake()->city(),
            'phone' => fake()->numerify('9########'),
            'nif' => fake()->unique()->numerify('#########'),
        ];
    }

    // Utilizador com o papel de administrador
    public function admin(): static
    {
        return $this->state(fn () => ['role_id' => $this->roleId(Role::ADMIN)]);
    }

    // Utilizador com o papel de cliente
    public function cliente(): static
    {
        return $this->state(fn () => ['role_id' => $this->roleId(Role::CLIENTE)]);
    }

    // Acabou de entrar pelo Auth0 e ainda não preencheu morada, telefone e NIF
    public function incompleteProfile(): static
    {
        return $this->state(fn () => ['address' => null, 'phone' => null, 'nif' => null]);
    }

    // Procura o papel pelo nome e cria-o se ainda não existir
    private function roleId(string $name): int
    {
        return Role::firstOrCreate(['name' => $name])->id;
    }
}
