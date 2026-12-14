<?php

namespace Tests\Unit\Services;

use App\Enums\MachineStatus;
use App\Enums\PaymentStatus;
use App\Enums\RentalStatus;
use App\Models\Machine;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\User;
use App\Services\DashboardStats;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Números do dashboard (RF20). O tempo fica fixo em 01/01/2027.
 */
class DashboardStatsTest extends TestCase
{
    use RefreshDatabase;

    private DashboardStats $stats;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-01');
        $this->stats = new DashboardStats();
    }

    public function test_maquinas_por_estado_inclui_os_tres_estados(): void
    {
        Machine::factory()->count(2)->status(MachineStatus::Disponivel)->create();
        Machine::factory()->status(MachineStatus::Manutencao)->create();

        $this->assertSame(
            ['disponivel' => 2, 'manutencao' => 1, 'indisponivel' => 0],
            $this->stats->machinesByStatus()
        );
    }

    public function test_conta_alugueres_ativos_e_pendentes(): void
    {
        Rental::factory()->count(2)->status(RentalStatus::Ativo)->between('2026-12-28', '2027-01-03')->create();
        Rental::factory()->status(RentalStatus::Pendente)->create();
        Rental::factory()->status(RentalStatus::Aprovado)->create();

        $this->assertSame(2, $this->stats->activeRentalsCount());
        $this->assertSame(1, $this->stats->pendingRentalsCount());
    }

    public function test_devolucoes_em_atraso_sao_ativos_com_data_de_devolucao_passada(): void
    {
        $atrasado = Rental::factory()->status(RentalStatus::Ativo)->between('2026-12-10', '2026-12-20')->create();
        Rental::factory()->status(RentalStatus::Ativo)->between('2026-12-28', '2027-01-05')->create();
        Rental::factory()->status(RentalStatus::Devolvido)->between('2026-12-01', '2026-12-05')->create();

        $overdue = $this->stats->overdueRentals();

        $this->assertCount(1, $overdue);
        $this->assertTrue($overdue->first()->is($atrasado));
        $this->assertTrue($overdue->first()->relationLoaded('user'));
    }

    public function test_maquinas_mais_alugadas_so_contam_alugueres_que_aconteceram(): void
    {
        [$m1, $m2, $m3] = Machine::factory()->count(3)->create();

        Rental::factory()->for($m1)->status(RentalStatus::Aprovado)->create();
        Rental::factory()->for($m1)->status(RentalStatus::Ativo)->between('2026-12-28', '2027-01-03')->create();
        Rental::factory()->for($m1)->status(RentalStatus::Devolvido)->between('2026-11-01', '2026-11-03')->create();
        Rental::factory()->for($m2)->status(RentalStatus::Devolvido)->between('2026-10-01', '2026-10-03')->create();
        Rental::factory()->for($m3)->status(RentalStatus::Rejeitado)->create();
        Rental::factory()->for($m3)->status(RentalStatus::Cancelado)->create();

        $top = $this->stats->topMachines();

        $this->assertSame([$m1->id, $m2->id], $top->pluck('id')->all());
        $this->assertSame(3, $top->first()->rentals_count);
    }

    public function test_receita_soma_so_os_pagamentos_pagos(): void
    {
        Payment::factory()->status(PaymentStatus::Pago)->create(['total_amount' => '100.50']);
        Payment::factory()->status(PaymentStatus::Pago)->create(['total_amount' => '200.00']);
        Payment::factory()->status(PaymentStatus::Pendente)->create(['total_amount' => '999.00']);

        $this->assertSame('300.50', $this->stats->revenue());
    }

    public function test_receita_por_mes_dos_ultimos_12_meses(): void
    {
        Payment::factory()->status(PaymentStatus::Pago)->create(['issue_date' => '2026-12-05', 'total_amount' => '100.00']);
        Payment::factory()->status(PaymentStatus::Pago)->create(['issue_date' => '2026-12-20', 'total_amount' => '50.00']);
        Payment::factory()->status(PaymentStatus::Pago)->create(['issue_date' => '2025-06-01', 'total_amount' => '70.00']); // fora dos 12 meses
        Payment::factory()->status(PaymentStatus::Falhado)->create(['issue_date' => '2026-11-10', 'total_amount' => '30.00']);

        $byMonth = $this->stats->revenueByMonth();

        $this->assertCount(12, $byMonth);
        $this->assertSame('2026-02', array_key_first($byMonth));
        $this->assertSame('2027-01', array_key_last($byMonth));
        $this->assertSame('150.00', $byMonth['2026-12']);
        $this->assertSame('0.00', $byMonth['2026-11']);
    }

    public function test_for_client_separa_os_alugueres_do_cliente(): void
    {
        $cliente = User::factory()->create();
        Rental::factory()->for($cliente)->status(RentalStatus::Ativo)->between('2026-12-28', '2027-01-03')->create();
        Rental::factory()->for($cliente)->status(RentalStatus::Aprovado)->create();
        Rental::factory()->for($cliente)->status(RentalStatus::Pendente)->create();
        Rental::factory()->for($cliente)->status(RentalStatus::Devolvido)->between('2026-11-01', '2026-11-03')->create();
        Rental::factory()->for($cliente)->status(RentalStatus::Cancelado)->create();
        Rental::factory()->status(RentalStatus::Ativo)->between('2026-12-28', '2027-01-03')->create(); // de outro cliente

        $data = $this->stats->forClient($cliente);

        $this->assertCount(2, $data['active']);
        $this->assertCount(1, $data['pending']);
        $this->assertCount(2, $data['past']);
        $this->assertTrue($data['active']->every(fn ($r) => $r->user_id === $cliente->id));
    }
}
