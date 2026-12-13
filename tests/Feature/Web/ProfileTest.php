<?php

namespace Tests\Feature\Web;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Perfil (RF05): o utilizador consulta e atualiza os seus próprios dados.
 */
class ProfileTest extends TestCase
{
    use RefreshDatabase;

    // Dados válidos do formulário; cada teste muda só o que precisa
    private function dados(array $alteracoes = []): array
    {
        return array_merge([
            'name' => 'Rui Pereira',
            'email' => 'rui@exemplo.pt',
            'address' => 'Rua da Lagoa, 5, Lagoa',
            'phone' => '912345678',
            'nif' => '123456789',
        ], $alteracoes);
    }

    public function test_visitante_vai_para_o_login(): void
    {
        $this->get(route('profile.show'))->assertRedirect(route('login'));
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
    }

    public function test_utilizador_ve_os_seus_dados(): void
    {
        $user = User::factory()->create(['name' => 'Ana Lavradora', 'nif' => '111222333']);

        $this->actingAs($user)->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Ana Lavradora')
            ->assertSee('111222333')
            ->assertSee('Cliente');
    }

    public function test_utilizador_atualiza_os_seus_dados(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('profile.update'), $this->dados())
            ->assertRedirect(route('profile.show'))
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertSame('Rui Pereira', $user->name);
        $this->assertSame('123456789', $user->nif);
    }

    public function test_pode_manter_o_proprio_email_e_nif(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('profile.update'), $this->dados(['email' => $user->email, 'nif' => $user->nif]))
            ->assertSessionHasNoErrors();
    }

    public function test_nao_pode_mudar_o_proprio_papel(): void
    {
        $user = User::factory()->cliente()->create();
        $adminId = Role::firstOrCreate(['name' => Role::ADMIN])->id;

        $this->actingAs($user)->put(route('profile.update'), $this->dados(['role_id' => $adminId]));

        $this->assertFalse($user->fresh()->isAdmin());
    }

    public function test_dados_invalidos_nao_sao_gravados(): void
    {
        $outro = User::factory()->create();
        $user = User::factory()->create(['name' => 'Original']);

        $this->actingAs($user)->put(route('profile.update'), $this->dados(['nif' => '123']))->assertSessionHasErrors('nif');
        $this->actingAs($user)->put(route('profile.update'), $this->dados(['nif' => $outro->nif]))->assertSessionHasErrors('nif');
        $this->actingAs($user)->put(route('profile.update'), $this->dados(['email' => $outro->email]))->assertSessionHasErrors('email');
        $this->actingAs($user)->put(route('profile.update'), $this->dados(['phone' => '']))->assertSessionHasErrors('phone');
        $this->actingAs($user)->put(route('profile.update'), $this->dados(['address' => '']))->assertSessionHasErrors('address');

        $this->assertSame('Original', $user->fresh()->name);
    }

    public function test_perfil_incompleto_e_mandado_completar_e_volta_a_pagina_pedida(): void
    {
        $user = User::factory()->incompleteProfile()->create();

        // Tenta abrir uma página que exige perfil completo → vai para o formulário do perfil
        $this->actingAs($user)->get(route('api-token.show'))
            ->assertRedirect(route('profile.edit'));

        // O formulário abre (não fica em ciclo) e explica o que falta
        $this->get(route('profile.edit'))->assertOk()->assertSee('Complete o seu perfil');

        // Depois de completar volta à página que tinha pedido
        $this->put(route('profile.update'), $this->dados(['email' => $user->email]))
            ->assertRedirect(route('api-token.show'));

        $this->assertTrue($user->fresh()->hasCompletedProfile());
    }

    public function test_muda_a_palavra_passe_com_a_atual_correta(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('profile.password'), [
            'current_password' => 'password',
            'password' => 'novasenha123',
            'password_confirmation' => 'novasenha123',
        ])->assertRedirect(route('profile.show'))->assertSessionHas('success');

        $this->assertTrue(Hash::check('novasenha123', $user->fresh()->password));
    }

    public function test_palavra_passe_atual_errada_e_recusada(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('profile.password'), [
            'current_password' => 'errada',
            'password' => 'novasenha123',
            'password_confirmation' => 'novasenha123',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_navbar_tem_link_para_o_perfil(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('home'))
            ->assertSee(route('profile.show'));
    }
}
