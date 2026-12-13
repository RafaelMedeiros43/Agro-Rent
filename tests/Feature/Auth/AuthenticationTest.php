<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Entrar e sair com email e palavra-passe (RF01). Baseado nos testes do Laravel Breeze.
 */
class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_pagina_de_login_abre(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Entrar');
    }

    public function test_utilizador_entra_com_email_e_palavra_passe(): void
    {
        $user = User::factory()->create();

        $response = $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard'));
    }

    public function test_palavra_passe_errada_nao_entra(): void
    {
        $user = User::factory()->create();

        $this->from(route('login'))->post(route('login'), [
            'email' => $user->email,
            'password' => 'errada',
        ])->assertRedirect(route('login'))->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_utilizador_sai(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('logout'))->assertRedirect(route('home'));

        $this->assertGuest();
    }

    public function test_navbar_mostra_entrar_ou_nome_e_sair(): void
    {
        $this->get(route('home'))->assertSee('Entrar')->assertSee('Registar');

        $cliente = User::factory()->create(['name' => 'Ana Lavradora']);
        $this->actingAs($cliente)->get(route('home'))
            ->assertSee('Ana Lavradora')->assertSee('Sair')->assertDontSee('Administração');

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('home'))->assertSee('Administração');
    }
}
