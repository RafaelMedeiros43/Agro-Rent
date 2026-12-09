<?php

namespace Tests\Unit\Services;

use App\Enums\RentalStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Machine;
use App\Models\MaintenanceLog;
use App\Models\Rental;
use App\Services\MaintenanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Registo de manutenções com verificação de conflitos (RF19, Elemento B).
 */
class MaintenanceServiceTest extends TestCase
{
    use RefreshDatabase;

    private MaintenanceService $service;
    private Machine $machine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-01');

        $this->service = new MaintenanceService();
        $this->machine = Machine::factory()->create();
        // Aluguer aprovado de 10 a 12/01/2027
        Rental::factory()->for($this->machine)->status(RentalStatus::Aprovado)->between('2027-01-10', '2027-01-12')->create();
    }

    private function data(string $start, string $end): array
    {
        return ['start_date' => $start, 'end_date' => $end, 'reason' => 'Revisão anual', 'cost' => '150.00'];
    }

    public function test_maintenance_without_conflict_is_created(): void
    {
        $log = $this->service->create($this->machine, $this->data('2027-01-13', '2027-01-15'));

        $this->assertTrue($log->machine->is($this->machine));
        $this->assertSame('13/01/2027', $log->start_date->format('d/m/Y'));
        $this->assertSame('150.00', $log->fresh()->cost);
    }

    public function test_maintenance_overlapping_approved_rental_is_refused(): void
    {
        try {
            $this->service->create($this->machine, $this->data('2027-01-12', '2027-01-14'));
            $this->fail('Devia ter recusado a manutenção.');
        } catch (BusinessRuleException $e) {
            $this->assertSame('Existe um aluguer aprovado/ativo nesse período.', $e->getMessage());
        }

        $this->assertSame(0, MaintenanceLog::count());
    }

    public function test_maintenance_overlapping_active_rental_is_refused(): void
    {
        Rental::factory()->for($this->machine)->status(RentalStatus::Ativo)->between('2027-01-20', '2027-01-25')->create();

        $this->expectException(BusinessRuleException::class);
        $this->service->create($this->machine, $this->data('2027-01-25', '2027-01-26'));
    }

    public function test_pending_or_cancelled_rentals_do_not_block_maintenance(): void
    {
        Rental::factory()->for($this->machine)->status(RentalStatus::Pendente)->between('2027-02-01', '2027-02-03')->create();
        Rental::factory()->for($this->machine)->status(RentalStatus::Cancelado)->between('2027-02-01', '2027-02-03')->create();

        $log = $this->service->create($this->machine, $this->data('2027-02-01', '2027-02-03'));

        $this->assertModelExists($log);
    }

    public function test_rentals_of_other_machines_do_not_block(): void
    {
        $log = $this->service->create(Machine::factory()->create(), $this->data('2027-01-10', '2027-01-12'));

        $this->assertModelExists($log);
    }

    public function test_update_moves_dates_and_checks_conflicts(): void
    {
        $log = $this->service->create($this->machine, $this->data('2027-01-20', '2027-01-21'));

        $this->service->update($log, $this->data('2027-01-22', '2027-01-23'));
        $this->assertSame('22/01/2027', $log->fresh()->start_date->format('d/m/Y'));

        // Mover para cima do aluguer aprovado é recusado e nada muda
        try {
            $this->service->update($log, $this->data('2027-01-11', '2027-01-11'));
            $this->fail('Devia ter recusado a alteração.');
        } catch (BusinessRuleException) {
            $this->assertSame('22/01/2027', $log->fresh()->start_date->format('d/m/Y'));
        }
    }
}
