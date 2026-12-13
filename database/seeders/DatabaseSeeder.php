<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Ordem (docs/CONTRATOS.md): utilizadores (A) → inventário (B) → alugueres e pagamentos (C)
        $this->call([
            RoleSeeder::class,
            UserSeeder::class,
            CatalogSeeder::class,
            MachineSeeder::class,
            RentalSeeder::class,
        ]);
    }
}
