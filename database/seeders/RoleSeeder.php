<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Cria os dois papéis da aplicação. Pode correr várias vezes sem repetir.
 */
class RoleSeeder extends Seeder
{
    public function run(): void
    {
        Role::firstOrCreate(['name' => Role::ADMIN], ['description' => 'Administrador']);
        Role::firstOrCreate(['name' => Role::CLIENTE], ['description' => 'Cliente']);
    }
}
