<?php

namespace Tests\Feature\Admin;

use App\Enums\RentalStatus;
use App\Models\Machine;
use App\Models\MaintenanceLog;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Manutenções de uma máquina pelo admin: registo, histórico e bloqueio (RF19, Elemento B).
 */
class MaintenanceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Machine $machine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-01');

        $this->admin = User::factory()->admin()->create();
        $this->machine = Machine::factory()->create();
    }

    private function data(array $overrides = []): array
    {
        return array_merge([
            'start_date' => '2027-01-20',
            'end_date' => '2027-01-22',
            'reason' => 'Troca de óleo',
            'cost' => '120.00',
        ], $overrides);
    }

    public function test_admin_registers_maintenance_and_sees_history(): void
    {
        // Manutenção antiga, que também tem de aparecer no histórico
        MaintenanceLog::factory()->for($this->machine)->create([
            'start_date' => '2026-06-01', 'end_date' => '2026-06-02', 'reason' => 'Revisão anual',
        ]);

        $this->actingAs($this->admin)->get(route('admin.machines.maintenance.create', $this->machine))->assertOk();

        $this->actingAs($this->admin)
            ->post(route('admin.machines.maintenance.store', $this->machine), $this->data())
            ->assertRedirect(route('admin.machines.show', $this->machine))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('maintenance_logs', ['machine_id' => $this->machine->id, 'reason' => 'Troca de óleo']);

        $this->actingAs($this->admin)->get(route('admin.machines.show', $this->machine))
            ->assertOk()
            ->assertSee('Troca de óleo')
            ->assertSee('20/01/2027')
            ->assertSee('Revisão anual')
            ->assertSee('120,00 €');
    }

    public function test_maintenance_overlapping_approved_rental_shows_error(): void
    {
        Rental::factory()->for($this->machine)->status(RentalStatus::Aprovado)->between('2027-01-21', '2027-01-23')->create();

        $this->actingAs($this->admin)
            ->from(route('admin.machines.maintenance.create', $this->machine))
            ->post(route('admin.machines.maintenance.store', $this->machine), $this->data())
            ->assertRedirect(route('admin.machines.maintenance.create', $this->machine))
            ->assertSessionHas('error', 'Existe um aluguer aprovado/ativo nesse período.');

        $this->assertSame(0, MaintenanceLog::count());
    }

    public function test_maintenance_validation(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.machines.maintenance.store', $this->machine), $this->data([
                'end_date' => '2027-01-10', // antes do início
                'reason' => '',
                'cost' => '-5',
            ]))
            ->assertSessionHasErrors(['end_date', 'reason', 'cost']);
    }

    public function test_admin_edits_maintenance(): void
    {
        $log = MaintenanceLog::factory()->for($this->machine)->create(['start_date' => '2027-01-20', 'end_date' => '2027-01-21']);

        $this->actingAs($this->admin)->get(route('admin.machines.maintenance.edit', [$this->machine, $log]))->assertOk();

        $this->actingAs($this->admin)
            ->put(route('admin.machines.maintenance.update', [$this->machine, $log]), $this->data(['reason' => 'Pneus']))
            ->assertRedirect(route('admin.machines.show', $this->machine));

        $this->assertSame('Pneus', $log->fresh()->reason);
    }

    public function test_admin_deletes_maintenance(): void
    {
        $log = MaintenanceLog::factory()->for($this->machine)->create();

        $this->actingAs($this->admin)
            ->delete(route('admin.machines.maintenance.destroy', [$this->machine, $log]))
            ->assertRedirect(route('admin.machines.show', $this->machine))
            ->assertSessionHas('success');

        $this->assertModelMissing($log);
    }

    public function test_maintenance_of_another_machine_returns_404(): void
    {
        $otherLog = MaintenanceLog::factory()->for(Machine::factory())->create();

        $this->actingAs($this->admin)
            ->delete(route('admin.machines.maintenance.destroy', [$this->machine, $otherLog]))
            ->assertNotFound();

        $this->assertModelExists($otherLog);
    }

    public function test_cliente_cannot_register_maintenance(): void
    {
        $cliente = User::factory()->cliente()->create();

        $this->actingAs($cliente)
            ->post(route('admin.machines.maintenance.store', $this->machine), $this->data())
            ->assertForbidden();
    }
}
