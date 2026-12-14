<?php

namespace Tests\Feature\Auth;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Auto-registo (RF03): fica sempre com o papel de cliente e guarda nome, email, morada, telefone e NIF.
 */
class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    // Dados válidos de um registo; cada teste muda só o que precisa
    private function dados(array $alteracoes = []): array
    {
        return array_merge([
            'name' => 'Rui Pereira',
            'email' => 'rui@exemplo.pt',
            'address' => 'Rua da Lagoa, 5, Lagoa',
            'phone' => '912345678',
            'nif' => '123456789',
            'password' => 'segredo123',
            'password_confirmation' => 'segredo123',
        ], $alteracoes);
    }

    public function test_pagina_de_registo_abre(): void
    {
        $this->get(route('register'))->assertOk()->assertSee('NIF');
    }

    public function test_novo_utilizador_regista_se_como_cliente(): void
    {
        $this->post(route('register'), $this->dados())->assertRedirect(route('home'));

        $user = User::where('email', 'rui@exemplo.pt')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(Role::CLIENTE, $user->role->name);
        $this->assertTrue($user->hasCompletedProfile());
        $this->assertTrue(Hash::check('segredo123', $user->password));
    }

    public function test_nao_e_possivel_escolher_o_papel_no_registo(): void
    {
        Role::firstOrCreate(['name' => Role::ADMIN]);
        $adminRoleId = Role::where('name', Role::ADMIN)->value('id');

        $this->post(route('register'), $this->dados(['role_id' => $adminRoleId]));

        $this->assertFalse(User::where('email', 'rui@exemplo.pt')->firstOrFail()->isAdmin());
    }

    public function test_registo_invalido_nao_cria_utilizador(): void
    {
        User::factory()->create(['email' => 'usado@exemplo.pt', 'nif' => '999999999']);

        $this->post(route('register'), $this->dados(['nif' => '12345']))->assertSessionHasErrors('nif');
        $this->post(route('register'), $this->dados(['nif' => '999999999']))->assertSessionHasErrors('nif');
        $this->post(route('register'), $this->dados(['email' => 'usado@exemplo.pt']))->assertSessionHasErrors('email');
        $this->post(route('register'), $this->dados(['phone' => 'abc']))->assertSessionHasErrors('phone');
        $this->post(route('register'), $this->dados(['address' => '']))->assertSessionHasErrors('address');
        $this->post(route('register'), $this->dados(['password_confirmation' => 'outra']))->assertSessionHasErrors('password');

        $this->assertSame(1, User::count());
        $this->assertGuest();
    }
}
