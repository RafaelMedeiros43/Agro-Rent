<?php

namespace Tests\Feature;

use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Segurança (RNF01): CSRF, XSS, injeção de SQL e HTTPS.
 */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_formulario_sem_token_csrf_e_recusado_com_419(): void
    {
        // Nos testes o Laravel desliga o CSRF; fingimos que estamos em produção para o ligar.
        $this->app['env'] = 'production';

        $this->post(route('login'), ['email' => 'a@b.pt', 'password' => 'password'])
            ->assertStatus(419);
    }

    public function test_formularios_levam_o_token_csrf(): void
    {
        $this->get(route('login'))->assertSee('name="_token"', false);
        $this->get(route('register'))->assertSee('name="_token"', false);
    }

    public function test_texto_do_utilizador_e_escapado_xss(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create(['name' => '<script>alert(1)</script>']);

        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_pesquisa_nao_permite_injecao_de_sql(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create(['name' => 'Joana Silva']);

        // Se o texto fosse colado no SQL, "' OR '1'='1" devolvia todos os utilizadores.
        $this->actingAs($admin)->get(route('admin.users.index', ['search' => "' OR '1'='1"]))
            ->assertOk()
            ->assertDontSee('Joana Silva');
    }

    public function test_em_producao_os_links_usam_https(): void
    {
        $this->app['env'] = 'production';
        (new AppServiceProvider($this->app))->boot();

        $this->assertStringStartsWith('https://', url('/'));

        URL::forceScheme(null);
    }
}
