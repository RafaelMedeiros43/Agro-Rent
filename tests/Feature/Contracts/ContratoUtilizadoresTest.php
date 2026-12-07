<?php

namespace Tests\Feature\Contracts;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Contratos da parte do Elemento A (utilizadores) usados pelos outros.
 * Ver docs/CONTRATOS.md (secções 3, 4 e 6).
 * Enquanto a tabela users não tiver role_id, os testes saltam.
 */
class ContratoUtilizadoresTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasColumn('users', 'role_id')) {
            $this->markTestSkipped('À espera do Elemento A (users.role_id).');
        }
    }

    public function test_factory_cria_admin_e_cliente(): void
    {
        $admin = User::factory()->admin()->create();
        $cliente = User::factory()->cliente()->create();

        $this->assertTrue($admin->isAdmin());
        $this->assertFalse($cliente->isAdmin());
    }

    public function test_middlewares_de_papel_e_perfil_registados(): void
    {
        $aliases = app('router')->getMiddleware();

        $this->assertArrayHasKey('role', $aliases);
        $this->assertArrayHasKey('profile.completed', $aliases);
    }
}
