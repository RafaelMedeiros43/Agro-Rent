<?php

namespace Tests\Feature\Web;

use App\Enums\RentalStatus;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Página do dashboard (RF20): o admin vê o resumo da AgroRent, o cliente vê os seus alugueres.
 */
class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-01');
    }

    public function test_visitante_vai_para_o_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_admin_ve_o_resumo_e_as_devolucoes_em_atraso(): void
    {
        $atrasado = Rental::factory()->status(RentalStatus::Ativo)->between('2026-12-10', '2026-12-20')->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewIs('dashboard.admin')
            ->assertSee('Devoluções em atraso')
            ->assertSee($atrasado->machine->license_plate)
            ->assertSee($atrasado->user->name);
    }

    public function test_cliente_ve_so_os_seus_alugueres(): void
    {
        $cliente = User::factory()->create();
        $meu = Rental::factory()->for($cliente)->status(RentalStatus::Pendente)->create();
        $outro = Rental::factory()->status(RentalStatus::Pendente)->create();

        $this->actingAs($cliente)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewIs('dashboard.cliente')
            ->assertSee($meu->machine->display_name)
            ->assertDontSee($outro->machine->display_name);
    }

    public function test_perfil_incompleto_vai_completar_o_perfil(): void
    {
        $this->actingAs(User::factory()->incompleteProfile()->create())
            ->get(route('dashboard'))
            ->assertRedirect(route('profile.edit'));
    }

    public function test_dashboard_vazio_abre_sem_erros(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('dashboard'))->assertOk();
        $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertOk();
    }
}
