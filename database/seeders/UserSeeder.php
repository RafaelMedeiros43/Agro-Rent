<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Admin e cliente de demonstração (emails do .env) e 20 clientes de exemplo.
 * Todas as contas têm a palavra-passe "password" (só para demonstração).
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = Role::where('name', Role::ADMIN)->firstOrFail();
        $cliente = Role::where('name', Role::CLIENTE)->firstOrFail();

        // firstOrCreate pelo email: correr o seeder outra vez não cria repetidos
        User::firstOrCreate(
            ['email' => env('ADMIN_EMAIL') ?: 'admin@agrorent.test'],
            [
                'role_id' => $admin->id,
                'name' => 'Administrador AgroRent',
                'password' => 'password',
                'address' => 'Rua Dr. Aristides Moreira da Mota, 1, Ponta Delgada',
                'phone' => '296000000',
                'nif' => '500000000',
            ]
        );

        User::firstOrCreate(
            ['email' => env('DEMO_CLIENT_EMAIL') ?: 'cliente@agrorent.test'],
            [
                'role_id' => $cliente->id,
                'name' => 'João Agricultor',
                'password' => 'password',
                'address' => 'Caminho da Levada, 25, Ribeira Grande',
                'phone' => '912000000',
                'nif' => '200000000',
            ]
        );

        User::factory()->count(20)->create(['role_id' => $cliente->id]);
    }
}
