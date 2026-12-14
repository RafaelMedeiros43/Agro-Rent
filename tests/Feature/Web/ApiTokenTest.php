<?php

namespace Tests\Feature\Web;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Página "Token da API": o utilizador gera o token para usar a API (RF21).
 */
class ApiTokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitante_vai_para_o_login(): void
    {
        $this->get(route('api-token.show'))->assertRedirect(route('login'));
    }

    public function test_pagina_abre_sem_token(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('api-token.show'))
            ->assertOk()
            ->assertSee('Ainda não gerou nenhum token.');
    }

    public function test_gerar_token_mostra_o_uma_vez_e_o_token_funciona(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('api-token.store'));
        $response->assertRedirect(route('api-token.show'))->assertSessionHas('token');

        $token = session('token');

        // Na página seguinte aparece o token
        $this->get(route('api-token.show'))->assertSee($token);

        // E o token dá acesso à API (sem a sessão da web)
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.id', $user->id);
    }

    public function test_gerar_outra_vez_substitui_o_token_antigo(): void
    {
        $user = User::factory()->create();
        $antigo = $user->createToken('antigo')->plainTextToken;

        $this->actingAs($user)->post(route('api-token.store'));

        $this->assertSame(1, $user->tokens()->count());
        $this->app['auth']->forgetGuards();
        $this->withToken($antigo)->getJson('/api/v1/me')->assertStatus(401);
    }

    public function test_revogar_apaga_o_token(): void
    {
        $user = User::factory()->create();
        $user->createToken('web');

        $this->actingAs($user)->delete(route('api-token.destroy'))
            ->assertRedirect(route('api-token.show'))
            ->assertSessionHas('success');

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_navbar_tem_link_para_o_token(): void
    {
        $this->actingAs(User::factory()->create())->get(route('home'))->assertSee('Token da API');
    }
}
