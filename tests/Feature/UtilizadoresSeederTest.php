<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Seeders dos utilizadores (Elemento A): papéis, admin, cliente de demonstração e clientes (RNF07).
 * Os emails vêm do phpunit.xml (ADMIN_EMAIL e DEMO_CLIENT_EMAIL).
 */
class UtilizadoresSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_roles_admin_e_cliente(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(RoleSeeder::class); // pode correr duas vezes sem repetir

        $this->assertEqualsCanonicalizing([Role::ADMIN, Role::CLIENTE], Role::pluck('name')->all());
    }

    public function test_admin_e_cliente_demo(): void
    {
        $this->seed([RoleSeeder::class, UserSeeder::class]);

        $admin = User::where('email', 'admin@agrorent.test')->firstOrFail();
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($admin->hasCompletedProfile());
        $this->assertTrue(Hash::check('password', $admin->password)); // palavra-passe das contas demo

        $demo = User::where('email', 'cliente@agrorent.test')->firstOrFail();
        $this->assertSame(Role::CLIENTE, $demo->role->name);
        $this->assertTrue($demo->hasCompletedProfile());
        $this->assertTrue(Hash::check('password', $demo->password));
    }

    public function test_ha_pelo_menos_20_clientes(): void
    {
        $this->seed([RoleSeeder::class, UserSeeder::class]);

        $clientes = User::whereHas('role', fn ($q) => $q->where('name', Role::CLIENTE))->count();
        $this->assertGreaterThanOrEqual(20, $clientes);
        $this->assertSame(1, User::whereHas('role', fn ($q) => $q->where('name', Role::ADMIN))->count());
    }

    public function test_user_seeder_pode_correr_duas_vezes_sem_repetir_admin_e_demo(): void
    {
        $this->seed([RoleSeeder::class, UserSeeder::class]);
        $this->seed(UserSeeder::class);

        $this->assertSame(1, User::where('email', 'admin@agrorent.test')->count());
        $this->assertSame(1, User::where('email', 'cliente@agrorent.test')->count());
    }
}
