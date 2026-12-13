<?php

namespace Tests\Feature\Api;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * API de utilizadores (RF21 + RF04), só para o admin: /api/v1/users.
 */
class UserApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        Sanctum::actingAs($this->admin);
    }

    public function test_admin_lista_utilizadores_paginados(): void
    {
        User::factory()->count(3)->create();

        $this->getJson('/api/v1/users')
            ->assertOk()
            ->assertJsonCount(4, 'data')
            ->assertJsonStructure(['data' => [['id', 'name', 'email', 'address', 'phone', 'nif', 'role']], 'links', 'meta'])
            ->assertJsonMissingPath('data.0.password');
    }

    public function test_admin_pesquisa_por_nome_email_ou_nif(): void
    {
        User::factory()->create(['name' => 'Rui Pereira']);
        User::factory()->create(['nif' => '555666777']);

        $this->getJson('/api/v1/users?search=Rui')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Rui Pereira');
        $this->getJson('/api/v1/users?search=555666777')->assertJsonCount(1, 'data');
    }

    public function test_admin_cria_utilizador(): void
    {
        $cliente = Role::firstOrCreate(['name' => Role::CLIENTE]);

        $this->postJson('/api/v1/users', [
            'name' => 'Marta Sousa',
            'email' => 'marta@exemplo.pt',
            'role_id' => $cliente->id,
            'phone' => '913000000',
            'password' => 'segredo123',
        ])->assertCreated()->assertJsonPath('data.role', 'cliente');

        $marta = User::where('email', 'marta@exemplo.pt')->firstOrFail();
        $this->assertTrue(Hash::check('segredo123', $marta->password));
        // Sem morada e NIF: vai ter de completar o perfil quando entrar
        $this->assertFalse($marta->hasCompletedProfile());
    }

    public function test_admin_ve_um_utilizador(): void
    {
        $user = User::factory()->create();

        $this->getJson("/api/v1/users/{$user->id}")
            ->assertOk()
            ->assertJsonPath('data.email', $user->email);
    }

    public function test_admin_atualiza_e_muda_o_papel_sem_mudar_a_palavra_passe(): void
    {
        $user = User::factory()->create();
        $admin = Role::firstOrCreate(['name' => Role::ADMIN]);

        $this->putJson("/api/v1/users/{$user->id}", [
            'name' => 'Nome Novo',
            'email' => $user->email,   // o próprio email não conta como repetido
            'role_id' => $admin->id,
            'nif' => $user->nif,       // nem o próprio NIF
        ])->assertOk()->assertJsonPath('data.role', 'admin');

        $user->refresh();
        $this->assertSame('Nome Novo', $user->name);
        $this->assertTrue($user->isAdmin());
        $this->assertTrue(Hash::check('password', $user->password)); // palavra-passe vazia = fica a mesma
    }

    public function test_email_e_nif_repetidos_sao_recusados(): void
    {
        $outro = User::factory()->create();
        $user = User::factory()->create();

        $this->putJson("/api/v1/users/{$user->id}", [
            'name' => $user->name,
            'email' => $outro->email,
            'role_id' => $user->role_id,
            'nif' => $outro->nif,
        ])->assertStatus(422)->assertJsonValidationErrors(['email', 'nif']);
    }

    public function test_nao_remove_utilizador_com_alugueres(): void
    {
        $user = User::factory()->create();
        \App\Models\Rental::factory()->for($user)->create();

        $this->deleteJson("/api/v1/users/{$user->id}")
            ->assertStatus(422)
            ->assertExactJson(['message' => 'Não é possível remover: o utilizador tem alugueres.']);

        $this->assertModelExists($user);
    }

    public function test_admin_remove_utilizador_e_os_seus_tokens(): void
    {
        $user = User::factory()->create();
        $user->createToken('teste');

        $this->deleteJson("/api/v1/users/{$user->id}")->assertNoContent();

        $this->assertModelMissing($user);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
