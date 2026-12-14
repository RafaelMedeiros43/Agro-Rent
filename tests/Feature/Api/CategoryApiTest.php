<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\EquipmentModel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * API v1 de categorias (RF21, Elemento B).
 */
class CategoryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_request_returns_401_json(): void
    {
        $this->getJson('/api/v1/categories')->assertUnauthorized()->assertJsonStructure(['message']);
    }

    public function test_cliente_lists_and_shows_categories(): void
    {
        $category = Category::factory()->create(['type' => 'Tratores']);
        EquipmentModel::factory()->for($category)->count(2)->create();
        $cliente = User::factory()->cliente()->create();

        $this->actingAs($cliente, 'sanctum')->getJson('/api/v1/categories')
            ->assertOk()
            ->assertJsonPath('data.0.type', 'Tratores')
            ->assertJsonPath('data.0.equipment_models_count', 2)
            ->assertJsonStructure(['data', 'links', 'meta']);

        $this->actingAs($cliente, 'sanctum')->getJson("/api/v1/categories/{$category->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $category->id);
    }

    public function test_admin_crud_category(): void
    {
        $admin = User::factory()->admin()->create();

        $id = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/categories', ['type' => 'Reboques', 'description' => 'Reboques agrícolas'])
            ->assertCreated()
            ->assertJsonPath('data.type', 'Reboques')
            ->json('data.id');

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/v1/categories/{$id}", ['type' => 'Reboques basculantes'])
            ->assertOk()
            ->assertJsonPath('data.type', 'Reboques basculantes');

        $this->actingAs($admin, 'sanctum')->deleteJson("/api/v1/categories/{$id}")->assertNoContent();

        $this->assertDatabaseMissing('categories', ['id' => $id]);
    }

    public function test_validation_error_returns_422_with_errors(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/categories', ['type' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('type');
    }

    public function test_cliente_cannot_create_category(): void
    {
        $cliente = User::factory()->cliente()->create();

        $this->actingAs($cliente, 'sanctum')
            ->postJson('/api/v1/categories', ['type' => 'Reboques'])
            ->assertForbidden();

        $this->assertSame(0, Category::count());
    }

    public function test_cannot_delete_category_with_models_returns_422(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();
        EquipmentModel::factory()->for($category)->create();

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/categories/{$category->id}")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Não é possível remover: existem registos associados.');

        $this->assertModelExists($category);
    }

    public function test_unknown_category_returns_404(): void
    {
        $this->actingAs(User::factory()->cliente()->create(), 'sanctum')
            ->getJson('/api/v1/categories/999')
            ->assertNotFound();
    }
}
