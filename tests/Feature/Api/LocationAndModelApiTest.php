<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\EquipmentModel;
use App\Models\Location;
use App\Models\Machine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * API v1 de localizações e de modelos de equipamento (RF21, Elemento B).
 */
class LocationAndModelApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    // ---------- Localizações ----------

    public function test_admin_crud_location(): void
    {
        $id = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/locations', ['name' => 'Horta'])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($this->admin, 'sanctum')->getJson('/api/v1/locations')->assertOk()->assertJsonPath('data.0.name', 'Horta');

        $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/v1/locations/{$id}", ['name' => 'Lagoa'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Lagoa');

        $this->actingAs($this->admin, 'sanctum')->deleteJson("/api/v1/locations/{$id}")->assertNoContent();
    }

    public function test_cannot_delete_location_with_machines(): void
    {
        $machine = Machine::factory()->create();

        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/v1/locations/{$machine->location_id}")
            ->assertUnprocessable();
    }

    public function test_cliente_cannot_change_locations(): void
    {
        $location = Location::factory()->create();
        $cliente = User::factory()->cliente()->create();

        $this->actingAs($cliente, 'sanctum')->getJson('/api/v1/locations')->assertOk();
        $this->actingAs($cliente, 'sanctum')->putJson("/api/v1/locations/{$location->id}", ['name' => 'X'])->assertForbidden();
        $this->actingAs($cliente, 'sanctum')->deleteJson("/api/v1/locations/{$location->id}")->assertForbidden();
    }

    // ---------- Modelos ----------

    public function test_admin_crud_equipment_model(): void
    {
        $category = Category::factory()->create(['type' => 'Tratores']);

        $id = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/equipment-models', ['category_id' => $category->id, 'brand' => 'Kubota', 'model_name' => 'M5-111'])
            ->assertCreated()
            ->assertJsonPath('data.brand', 'Kubota')
            ->assertJsonPath('data.category.type', 'Tratores')
            ->json('data.id');

        $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/v1/equipment-models/{$id}", ['category_id' => $category->id, 'brand' => 'Kubota', 'model_name' => 'M7-153'])
            ->assertOk()
            ->assertJsonPath('data.model_name', 'M7-153');

        $this->actingAs($this->admin, 'sanctum')->deleteJson("/api/v1/equipment-models/{$id}")->assertNoContent();
    }

    public function test_equipment_models_filter_by_category(): void
    {
        $tratores = Category::factory()->create();
        $model = EquipmentModel::factory()->for($tratores)->create();
        EquipmentModel::factory()->create();

        $this->actingAs(User::factory()->cliente()->create(), 'sanctum')
            ->getJson("/api/v1/equipment-models?category_id={$tratores->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $model->id);
    }

    public function test_duplicate_equipment_model_returns_422(): void
    {
        $existing = EquipmentModel::factory()->create(['brand' => 'Kubota', 'model_name' => 'M5-111']);

        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/equipment-models', ['category_id' => $existing->category_id, 'brand' => 'Kubota', 'model_name' => 'M5-111'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('model_name');
    }
}
