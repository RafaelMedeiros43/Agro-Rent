<?php

namespace Tests\Feature\Api;

use App\Enums\RentalStatus;
use App\Models\Machine;
use App\Models\MaintenanceLog;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * API v1 de manutenções (RF19, RF21, Elemento B). Só admin.
 */
class MaintenanceLogApiTest extends TestCase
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
            'machine_id' => $this->machine->id,
            'start_date' => '2027-01-20',
            'end_date' => '2027-01-22',
            'reason' => 'Revisão anual',
            'cost' => '200',
        ], $overrides);
    }

    public function test_admin_crud_maintenance_log(): void
    {
        $id = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/maintenance-logs', $this->data())
            ->assertCreated()
            ->assertJsonPath('data.start_date', '2027-01-20')
            ->assertJsonPath('data.cost', '200.00')
            ->json('data.id');

        $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/v1/maintenance-logs?machine_id={$this->machine->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/v1/maintenance-logs/{$id}", $this->data(['reason' => 'Pneus']))
            ->assertOk()
            ->assertJsonPath('data.reason', 'Pneus');

        $this->actingAs($this->admin, 'sanctum')->deleteJson("/api/v1/maintenance-logs/{$id}")->assertNoContent();
        $this->assertSame(0, MaintenanceLog::count());
    }

    public function test_maintenance_overlapping_approved_rental_returns_422(): void
    {
        Rental::factory()->for($this->machine)->status(RentalStatus::Aprovado)->between('2027-01-21', '2027-01-25')->create();

        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/maintenance-logs', $this->data())
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Existe um aluguer aprovado/ativo nesse período.');

        $this->assertSame(0, MaintenanceLog::count());
    }

    public function test_machine_id_is_required(): void
    {
        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/maintenance-logs', $this->data(['machine_id' => null]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('machine_id');
    }

    public function test_cliente_cannot_see_maintenance_logs(): void
    {
        $this->actingAs(User::factory()->cliente()->create(), 'sanctum')
            ->getJson('/api/v1/maintenance-logs')
            ->assertForbidden();
    }
}
