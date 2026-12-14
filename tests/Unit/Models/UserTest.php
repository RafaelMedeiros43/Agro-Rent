<?php

namespace Tests\Unit\Models;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Utilizadores e papéis: relação com Role e métodos de ajuda do User (Elemento A).
 */
class UserTest extends TestCase
{
    use RefreshDatabase;

    // Cria à mão um utilizador com o papel indicado e perfil completo
    private function makeUser(string $roleName, array $attributes = []): User
    {
        $role = Role::firstOrCreate(['name' => $roleName]);

        return User::create(array_merge([
            'role_id' => $role->id,
            'name' => 'Maria Silva',
            'email' => $roleName.'@exemplo.pt',
            'address' => 'Rua do Mercado, 10, Ponta Delgada',
            'phone' => '912345678',
            'nif' => '123456789',
            'password' => 'segredo123',
        ], $attributes));
    }

    public function test_user_role_helpers(): void
    {
        $admin = $this->makeUser(Role::ADMIN);
        $cliente = $this->makeUser(Role::CLIENTE, ['email' => 'outro@exemplo.pt', 'nif' => '987654321']);

        $this->assertSame('admin', $admin->role->name);
        $this->assertTrue($admin->isAdmin());
        $this->assertSame('cliente', $cliente->role->name);
        $this->assertFalse($cliente->isAdmin());

        // A relação inversa: o papel conhece os seus utilizadores
        $this->assertTrue($admin->role->users->contains($admin));

        // O cast "hashed" cifra a palavra-passe ao gravar
        $this->assertNotSame('segredo123', $admin->password);
        $this->assertTrue(Hash::check('segredo123', $admin->password));
    }

    public function test_factory_cria_admin_e_cliente(): void
    {
        $admins = User::factory()->admin()->count(2)->create();
        $cliente = User::factory()->cliente()->create();

        $this->assertTrue($admins[0]->isAdmin());
        $this->assertTrue($admins[1]->isAdmin());
        $this->assertFalse($cliente->isAdmin());

        // Reaproveita os papéis: só existem "admin" e "cliente", sem repetidos
        $this->assertSame(2, Role::count());
    }

    public function test_factory_por_omissao_cria_cliente_com_perfil_completo(): void
    {
        $user = User::factory()->create();

        $this->assertSame(Role::CLIENTE, $user->role->name);
        $this->assertTrue($user->hasCompletedProfile());
        $this->assertMatchesRegularExpression('/^\d{9}$/', $user->nif);
        // Palavra-passe por omissão "password", guardada cifrada e escondida no JSON
        $this->assertTrue(Hash::check('password', $user->password));
        $this->assertArrayNotHasKey('password', $user->toArray());
    }

    public function test_tabelas_para_login_com_palavra_passe(): void
    {
        $this->assertTrue(Schema::hasColumns('users', ['password', 'email_verified_at']));
        $this->assertFalse(Schema::hasColumn('users', 'auth0_id'));
        $this->assertTrue(Schema::hasTable('password_reset_tokens'));
    }

    public function test_factory_perfil_incompleto(): void
    {
        $user = User::factory()->incompleteProfile()->create();

        $this->assertFalse($user->hasCompletedProfile());
        $this->assertNull($user->nif);
    }

    public function test_perfil_completo_so_com_morada_telefone_e_nif(): void
    {
        $user = $this->makeUser(Role::CLIENTE);
        $this->assertTrue($user->hasCompletedProfile());

        $user->nif = null;
        $this->assertFalse($user->hasCompletedProfile());

        // Texto vazio conta como não preenchido
        $user->nif = '123456789';
        $user->phone = '';
        $this->assertFalse($user->hasCompletedProfile());
    }
}
