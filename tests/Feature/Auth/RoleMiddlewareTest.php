<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Middlewares "role" e "profile.completed" (RNF02), testados numa rota só para o teste.
 */
class RoleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Rota de teste com os mesmos middlewares do grupo admin
        Route::middleware(['web', 'auth', 'profile.completed', 'role:admin'])
            ->get('/_teste/admin', fn () => 'área de administração');
    }

    public function test_visitante_vai_para_o_login(): void
    {
        $this->get('/_teste/admin')->assertRedirect(route('login'));
    }

    public function test_admin_entra(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/_teste/admin')->assertOk()->assertSee('área de administração');
    }

    public function test_cliente_recebe_403(): void
    {
        $this->actingAs(User::factory()->cliente()->create())
            ->get('/_teste/admin')->assertForbidden();
    }

    public function test_perfil_incompleto_e_mandado_completar_o_perfil(): void
    {
        $this->actingAs(User::factory()->admin()->incompleteProfile()->create())
            ->get('/_teste/admin')
            ->assertRedirect(route('home'))
            ->assertSessionHas('error');
    }
}
