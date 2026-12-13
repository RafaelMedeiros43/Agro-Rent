<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    // Guarda a palavra-passe já cifrada para não a cifrar outra vez em cada utilizador (mais rápido)
    protected static ?string $password;

    /**
     * Por omissão: cliente com perfil completo e palavra-passe "password".
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'role_id' => fn () => $this->roleId(Role::CLIENTE),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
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

    // Ainda não preencheu morada, telefone e NIF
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
