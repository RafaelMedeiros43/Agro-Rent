<?php

namespace Tests\Feature\Contracts;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Contratos da parte do Elemento B (inventário) usados pelos outros.
 * Ver docs/CONTRATOS.md (secções 1 a 4).
 * Enquanto o model Machine não existir, os testes saltam.
 * (As classes do B são usadas pelo nome em texto para este ficheiro não dar erro antes de existirem.)
 */
class ContratoInventarioTest extends TestCase
{
    use RefreshDatabase;

    private const MACHINE = 'App\Models\Machine';
    private const MAINTENANCE = 'App\Models\MaintenanceLog';
    private const STATUS = 'App\Enums\MachineStatus';

    protected function setUp(): void
    {
        parent::setUp();

        if (! class_exists(self::MACHINE)) {
            $this->markTestSkipped('À espera do Elemento B (App\Models\Machine).');
        }
    }

    public function test_estados_da_maquina(): void
    {
        $status = self::STATUS;

        $this->assertSame('disponivel', $status::Disponivel->value);
        $this->assertSame('manutencao', $status::Manutencao->value);
        $this->assertSame('indisponivel', $status::Indisponivel->value);
    }

    public function test_tabelas_tem_as_colunas_do_contrato(): void
    {
        $this->assertTrue(Schema::hasColumns('machines', ['id', 'license_plate', 'status', 'daily_price']));
        $this->assertTrue(Schema::hasColumns('maintenance_logs', ['machine_id', 'start_date', 'end_date']));
    }

    public function test_factory_e_casts_da_maquina(): void
    {
        $machine = self::MACHINE;
        $status = self::STATUS;

        // A factory cria sozinha o modelo, a categoria e a localização
        $m = $machine::factory()->status($status::Indisponivel)->create(['daily_price' => 100]);

        $this->assertSame($status::Indisponivel, $m->fresh()->status);
        $this->assertSame('100.00', $m->fresh()->daily_price);
        $this->assertNotEmpty($m->display_name);
    }

    public function test_manutencao_pertence_a_maquina_e_tem_datas(): void
    {
        $machine = self::MACHINE;
        $maintenance = self::MAINTENANCE;

        $m = $machine::factory()->create();
        $log = $maintenance::factory()->for($m)->create(['start_date' => '2027-01-10', 'end_date' => '2027-01-12']);

        $this->assertTrue($m->maintenanceLogs()->first()->is($log));
        $this->assertSame('10/01/2027', $log->fresh()->start_date->format('d/m/Y'));
    }
}
