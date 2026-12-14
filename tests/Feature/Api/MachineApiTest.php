<?php

namespace Tests\Feature\Api;

use App\Enums\MachineStatus;
use App\Enums\RentalStatus;
use App\Models\EquipmentModel;
use App\Models\Location;
use App\Models\Machine;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * API v1 de máquinas (RF21, Elemento B): listagem com filtros e paginação, CRUD com fotografias.
 */
class MachineApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2027-01-01');
        Storage::fake('public');
    }

    private function photo(string $name = 'foto.jpg'): UploadedFile
    {
        return UploadedFile::fake()->create($name, 200, 'image/jpeg');
    }

    public function test_list_machines_paginated_json(): void
    {
        Machine::factory()->count(15)->create(['daily_price' => 120]);

        $this->actingAs(User::factory()->cliente()->create(), 'sanctum')
            ->getJson('/api/v1/machines')
            ->assertOk()
            ->assertJsonCount(12, 'data')
            ->assertJsonPath('meta.total', 15)
            ->assertJsonPath('data.0.daily_price', '120.00')
            ->assertJsonPath('data.0.status.value', 'disponivel')
            ->assertJsonPath('data.0.status.label', 'Disponível')
            ->assertJsonStructure(['data' => [['id', 'license_plate', 'display_name', 'image_urls', 'equipment_model' => ['category'], 'location']], 'links', 'meta']);
    }

    public function test_api_uses_same_filters_as_catalog(): void
    {
        $horta = Location::factory()->create();
        $inHorta = Machine::factory()->for($horta)->create(['daily_price' => 100]);
        Machine::factory()->for($horta)->create(['daily_price' => 500]);
        Machine::factory()->create(['daily_price' => 100]);

        $this->actingAs(User::factory()->cliente()->create(), 'sanctum')
            ->getJson("/api/v1/machines?location_id={$horta->id}&max_price=200")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $inHorta->id);
    }

    public function test_api_filter_by_dates_hides_rented_machine(): void
    {
        $free = Machine::factory()->create();
        $rented = Machine::factory()->create();
        Rental::factory()->for($rented)->status(RentalStatus::Ativo)->between('2027-01-01', '2027-01-05')->create();

        $this->actingAs(User::factory()->cliente()->create(), 'sanctum')
            ->getJson('/api/v1/machines?start_date=2027-01-03&end_date=2027-01-04')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $free->id);
    }

    public function test_invalid_filters_return_422(): void
    {
        $this->actingAs(User::factory()->cliente()->create(), 'sanctum')
            ->getJson('/api/v1/machines?start_date=2027-01-10&end_date=2027-01-05')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('end_date');
    }

    public function test_show_machine(): void
    {
        $machine = Machine::factory()->create();

        $this->actingAs(User::factory()->cliente()->create(), 'sanctum')
            ->getJson("/api/v1/machines/{$machine->id}")
            ->assertOk()
            ->assertJsonPath('data.license_plate', $machine->license_plate)
            ->assertJsonPath('data.display_name', $machine->display_name);
    }

    public function test_admin_creates_updates_and_deletes_machine_with_photos(): void
    {
        $admin = User::factory()->admin()->create();

        // Criar: multipart/form-data com photos[] (como o formulário web)
        $response = $this->actingAs($admin, 'sanctum')->post('/api/v1/machines', [
            'equipment_model_id' => EquipmentModel::factory()->create()->id,
            'location_id' => Location::factory()->create()->id,
            'license_plate' => 'AB-12-CD',
            'daily_price' => '150.50',
            'status' => 'disponivel',
            'photos' => [$this->photo('a.jpg'), $this->photo('b.jpg')],
        ], ['Accept' => 'application/json']);

        $response->assertCreated()->assertJsonPath('data.daily_price', '150.50')->assertJsonCount(2, 'data.image_urls');
        $machine = Machine::firstWhere('license_plate', 'AB-12-CD');
        $this->assertCount(2, $machine->image_paths);

        // Alterar: muda o estado e remove uma fotografia
        $this->actingAs($admin, 'sanctum')->put("/api/v1/machines/{$machine->id}", [
            'equipment_model_id' => $machine->equipment_model_id,
            'location_id' => $machine->location_id,
            'license_plate' => 'AB-12-CD',
            'daily_price' => '150.50',
            'status' => 'indisponivel',
            'remove_photos' => [$machine->image_paths[0]],
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.status.value', 'indisponivel')
            ->assertJsonCount(1, 'data.image_urls');

        // Apagar: 204 e as fotografias desaparecem
        $paths = $machine->fresh()->image_paths;
        $this->actingAs($admin, 'sanctum')->deleteJson("/api/v1/machines/{$machine->id}")->assertNoContent();
        $this->assertModelMissing($machine);
        foreach ($paths as $path) {
            Storage::disk('public')->assertMissing($path);
        }
    }

    public function test_cannot_delete_machine_with_rentals_returns_422(): void
    {
        $machine = Machine::factory()->create();
        Rental::factory()->for($machine)->status(RentalStatus::Devolvido)->between('2026-11-01', '2026-11-02')->create();

        $this->actingAs(User::factory()->admin()->create(), 'sanctum')
            ->deleteJson("/api/v1/machines/{$machine->id}")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Não é possível remover: existem registos associados.');
    }

    public function test_cliente_cannot_create_or_delete_machines(): void
    {
        $machine = Machine::factory()->status(MachineStatus::Disponivel)->create();
        $cliente = User::factory()->cliente()->create();

        $this->actingAs($cliente, 'sanctum')->postJson('/api/v1/machines', [])->assertForbidden();
        $this->actingAs($cliente, 'sanctum')->deleteJson("/api/v1/machines/{$machine->id}")->assertForbidden();

        $this->assertModelExists($machine);
    }
}
