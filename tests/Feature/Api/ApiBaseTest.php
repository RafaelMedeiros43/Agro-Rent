<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Base da API (RF21): autenticação por token (Sanctum) e erros sempre em JSON, com mensagem em pt.
 */
class ApiBaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_request_returns_401_json(): void
    {
        // Sem "Accept: application/json": mesmo assim a API responde em JSON
        $this->get('/api/v1/me')
            ->assertStatus(401)
            ->assertExactJson(['message' => 'Não autenticado.']);
    }

    public function test_token_verdadeiro_da_acesso_a_api(): void
    {
        $user = User::factory()->create(['name' => 'Ana Lavradora']);
        $token = $user->createToken('teste')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.name', 'Ana Lavradora')
            ->assertJsonPath('data.role', 'cliente')
            ->assertJsonMissingPath('data.password');
    }

    public function test_token_invalido_returns_401(): void
    {
        $this->withToken('1|token-que-nao-existe')->getJson('/api/v1/me')->assertStatus(401);
    }

    public function test_cliente_em_rota_de_admin_returns_403_json(): void
    {
        Sanctum::actingAs(User::factory()->cliente()->create());

        $this->get('/api/v1/users')
            ->assertForbidden()
            ->assertExactJson(['message' => 'Não tem permissão para esta operação.']);
    }

    public function test_registo_inexistente_returns_404_json(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->get('/api/v1/users/99999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Recurso não encontrado.']);
    }

    public function test_validation_error_returns_422_with_errors(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->post('/api/v1/users', ['email' => 'nao-e-email'])
            ->assertStatus(422)
            ->assertJsonStructure(['message', 'errors' => ['name', 'email', 'role_id', 'password']]);
    }

    public function test_regra_de_negocio_returns_422_com_mensagem(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        // BusinessRuleException → 422 {"message": ...}
        $this->delete("/api/v1/users/{$admin->id}")
            ->assertStatus(422)
            ->assertExactJson(['message' => 'Não pode remover a sua própria conta.']);
    }
}
