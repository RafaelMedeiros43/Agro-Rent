<?php

namespace Tests\Unit\Services;

use App\Enums\MachineStatus;
use App\Enums\RentalStatus;
use App\Models\Machine;
use App\Models\MaintenanceLog;
use App\Models\Rental;
use App\Services\AvailabilityService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Regra de conflito (RF11): uma máquina não pode ser alugada se houver um aluguer aprovado/ativo
 * ou uma manutenção que se sobreponha, ou se estiver indisponível.
 */
class AvailabilityServiceTest extends TestCase
{
    use RefreshDatabase;

    private AvailabilityService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-01');
        $this->service = app(AvailabilityService::class);
    }

    private function conflict(Machine $machine, string $start, string $end): ?string
    {
        return $this->service->conflictFor($machine, Carbon::parse($start), Carbon::parse($end));
    }

    public function test_no_conflict_when_free(): void
    {
        $this->assertNull($this->conflict(Machine::factory()->create(), '2027-01-10', '2027-01-12'));
    }

    public function test_conflict_with_approved_rental_overlapping(): void
    {
        $machine = Machine::factory()->create();
        Rental::factory()->for($machine)->status(RentalStatus::Aprovado)->between('2027-01-10', '2027-01-12')->create();

        $this->assertSame(
            'A máquina já está alugada entre 10/01/2027 e 12/01/2027.',
            $this->conflict($machine, '2027-01-12', '2027-01-14')
        );
    }

    public function test_active_rental_also_blocks(): void
    {
        $machine = Machine::factory()->create();
        Rental::factory()->for($machine)->status(RentalStatus::Ativo)->between('2027-01-10', '2027-01-12')->create();

        $this->assertStringContainsString('já está alugada', $this->conflict($machine, '2027-01-08', '2027-01-10'));
    }

    public function test_adjacent_ranges_do_not_conflict(): void
    {
        $machine = Machine::factory()->create();
        Rental::factory()->for($machine)->status(RentalStatus::Aprovado)->between('2027-01-10', '2027-01-12')->create();

        $this->assertNull($this->conflict($machine, '2027-01-13', '2027-01-15'));
    }

    public function test_pending_rentals_do_not_block(): void
    {
        $machine = Machine::factory()->create();
        Rental::factory()->for($machine)->status(RentalStatus::Pendente)->between('2027-01-10', '2027-01-12')->create();

        $this->assertNull($this->conflict($machine, '2027-01-10', '2027-01-12'));
    }

    public function test_ignores_the_rental_being_approved(): void
    {
        $machine = Machine::factory()->create();
        $rental = Rental::factory()->for($machine)->status(RentalStatus::Aprovado)->between('2027-01-10', '2027-01-12')->create();

        $this->assertNull($this->service->conflictFor($machine, Carbon::parse('2027-01-10'), Carbon::parse('2027-01-12'), $rental->id));
    }

    public function test_conflict_with_maintenance(): void
    {
        $machine = Machine::factory()->create();
        MaintenanceLog::factory()->for($machine)->create(['start_date' => '2027-01-11', 'end_date' => '2027-01-11']);

        $this->assertSame(
            'A máquina está em manutenção entre 11/01/2027 e 11/01/2027.',
            $this->conflict($machine, '2027-01-10', '2027-01-12')
        );
    }

    public function test_unavailable_machine_conflicts(): void
    {
        $machine = Machine::factory()->status(MachineStatus::Indisponivel)->create();

        $this->assertSame('A máquina está indisponível.', $this->conflict($machine, '2027-01-10', '2027-01-12'));
    }

    // O filtro do catálogo (B) usa a mesma regra, mas em SQL
    public function test_available_between_matches_conflict_rule(): void
    {
        $free = Machine::factory()->create();
        $rented = Machine::factory()->create();
        $inMaintenance = Machine::factory()->create();
        $unavailable = Machine::factory()->status(MachineStatus::Indisponivel)->create();
        $onlyPending = Machine::factory()->create();

        Rental::factory()->for($rented)->status(RentalStatus::Ativo)->between('2027-01-09', '2027-01-10')->create();
        MaintenanceLog::factory()->for($inMaintenance)->create(['start_date' => '2027-01-12', 'end_date' => '2027-01-20']);
        Rental::factory()->for($onlyPending)->status(RentalStatus::Pendente)->between('2027-01-10', '2027-01-12')->create();

        $ids = $this->service
            ->availableBetween(Machine::query(), Carbon::parse('2027-01-10'), Carbon::parse('2027-01-12'))
            ->pluck('id')->all();

        $this->assertEqualsCanonicalizing([$free->id, $onlyPending->id], $ids);
        $this->assertNotContains($unavailable->id, $ids);
    }
}
