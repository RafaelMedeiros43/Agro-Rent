<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\EquipmentModel;
use App\Models\Location;
use App\Models\Machine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * CRUD de administração de Categorias, Localizações e Modelos (RF06, Elemento B).
 */
class CatalogCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    // ---------- Categorias ----------

    public function test_admin_sees_categories_list(): void
    {
        Category::factory()->create(['type' => 'Tratores']);

        $this->actingAs($this->admin)->get(route('admin.categories.index'))
            ->assertOk()
            ->assertSee('Tratores');
    }

    public function test_admin_can_create_category(): void
    {
        $this->actingAs($this->admin)->get(route('admin.categories.create'))->assertOk();

        $this->actingAs($this->admin)
            ->post(route('admin.categories.store'), ['type' => 'Reboques', 'description' => 'Reboques agrícolas'])
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('categories', ['type' => 'Reboques', 'description' => 'Reboques agrícolas']);
    }

    public function test_admin_can_update_category(): void
    {
        $category = Category::factory()->create(['type' => 'Tratores']);

        $this->actingAs($this->admin)->get(route('admin.categories.edit', $category))->assertOk()->assertSee('Tratores');

        $this->actingAs($this->admin)
            ->put(route('admin.categories.update', $category), ['type' => 'Tratores agrícolas', 'description' => null])
            ->assertRedirect(route('admin.categories.index'));

        $this->assertSame('Tratores agrícolas', $category->fresh()->type);
    }

    public function test_admin_marks_category_as_accessory_and_back(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.categories.store'), ['type' => 'Reboques', 'is_accessory' => '1']);
        $category = Category::firstWhere('type', 'Reboques');
        $this->assertTrue($category->is_accessory);

        // Checkbox desmarcada: o browser não envia o campo → volta a "Máquina"
        $this->actingAs($this->admin)
            ->put(route('admin.categories.update', $category), ['type' => 'Reboques']);
        $this->assertFalse($category->fresh()->is_accessory);
    }

    public function test_admin_can_delete_category(): void
    {
        $category = Category::factory()->create();

        $this->actingAs($this->admin)
            ->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('success');

        $this->assertModelMissing($category);
    }

    public function test_validation_errors_are_shown(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.categories.create'))
            ->post(route('admin.categories.store'), ['type' => ''])
            ->assertRedirect(route('admin.categories.create'))
            ->assertSessionHasErrors('type');

        $this->assertSame(0, Category::count());
    }

    public function test_category_type_must_be_unique_except_itself(): void
    {
        Category::factory()->create(['type' => 'Tratores']);
        $other = Category::factory()->create(['type' => 'Reboques']);

        $this->actingAs($this->admin)
            ->post(route('admin.categories.store'), ['type' => 'Tratores'])
            ->assertSessionHasErrors('type');

        // Guardar sem mudar o nome não é um duplicado
        $this->actingAs($this->admin)
            ->put(route('admin.categories.update', $other), ['type' => 'Reboques'])
            ->assertSessionHasNoErrors();
    }

    public function test_cannot_delete_category_with_models(): void
    {
        $category = Category::factory()->create();
        EquipmentModel::factory()->for($category)->create();

        $this->actingAs($this->admin)
            ->delete(route('admin.categories.destroy', $category))
            ->assertRedirect()
            ->assertSessionHas('error', 'Não é possível remover: existem registos associados.');

        $this->assertModelExists($category);
    }

    // ---------- Localizações ----------

    public function test_admin_can_create_location(): void
    {
        $this->actingAs($this->admin)->get(route('admin.locations.create'))->assertOk();

        $this->actingAs($this->admin)
            ->post(route('admin.locations.store'), ['name' => 'Horta'])
            ->assertRedirect(route('admin.locations.index'));

        $this->assertDatabaseHas('locations', ['name' => 'Horta']);
        $this->actingAs($this->admin)->get(route('admin.locations.index'))->assertOk()->assertSee('Horta');
    }

    public function test_admin_can_update_location(): void
    {
        $location = Location::factory()->create(['name' => 'Horta']);

        $this->actingAs($this->admin)->get(route('admin.locations.edit', $location))->assertOk();

        $this->actingAs($this->admin)
            ->put(route('admin.locations.update', $location), ['name' => 'Lagoa'])
            ->assertRedirect(route('admin.locations.index'));

        $this->assertSame('Lagoa', $location->fresh()->name);
    }

    public function test_admin_can_delete_location(): void
    {
        $location = Location::factory()->create();

        $this->actingAs($this->admin)->delete(route('admin.locations.destroy', $location))->assertSessionHas('success');

        $this->assertModelMissing($location);
    }

    public function test_cannot_delete_location_with_machines(): void
    {
        $machine = Machine::factory()->create();

        $this->actingAs($this->admin)
            ->delete(route('admin.locations.destroy', $machine->location))
            ->assertSessionHas('error');

        $this->assertModelExists($machine->location);
    }

    // ---------- Modelos ----------

    public function test_admin_can_create_equipment_model(): void
    {
        $category = Category::factory()->create();

        $this->actingAs($this->admin)->get(route('admin.equipment-models.create'))->assertOk()->assertSee($category->type);

        $this->actingAs($this->admin)
            ->post(route('admin.equipment-models.store'), [
                'category_id' => $category->id,
                'brand' => 'Kubota',
                'model_name' => 'M5-111',
            ])
            ->assertRedirect(route('admin.equipment-models.index'));

        $this->assertDatabaseHas('equipment_models', ['category_id' => $category->id, 'brand' => 'Kubota', 'model_name' => 'M5-111']);
        $this->actingAs($this->admin)->get(route('admin.equipment-models.index'))->assertOk()->assertSee('M5-111');
    }

    public function test_admin_can_update_equipment_model(): void
    {
        $model = EquipmentModel::factory()->create(['brand' => 'Kubota', 'model_name' => 'M5-111']);

        $this->actingAs($this->admin)->get(route('admin.equipment-models.edit', $model))->assertOk();

        $this->actingAs($this->admin)
            ->put(route('admin.equipment-models.update', $model), [
                'category_id' => $model->category_id,
                'brand' => 'Kubota',
                'model_name' => 'M7-153',
            ])
            ->assertRedirect(route('admin.equipment-models.index'));

        $this->assertSame('M7-153', $model->fresh()->model_name);
    }

    public function test_admin_can_delete_equipment_model(): void
    {
        $model = EquipmentModel::factory()->create();

        $this->actingAs($this->admin)->delete(route('admin.equipment-models.destroy', $model))->assertSessionHas('success');

        $this->assertModelMissing($model);
    }

    public function test_equipment_model_brand_and_name_pair_is_unique(): void
    {
        $existing = EquipmentModel::factory()->create(['brand' => 'Kubota', 'model_name' => 'M5-111']);

        // Mesma marca e mesmo modelo → erro
        $this->actingAs($this->admin)
            ->post(route('admin.equipment-models.store'), [
                'category_id' => $existing->category_id, 'brand' => 'Kubota', 'model_name' => 'M5-111',
            ])
            ->assertSessionHasErrors('model_name');

        // Mesmo nome noutra marca → permitido
        $this->actingAs($this->admin)
            ->post(route('admin.equipment-models.store'), [
                'category_id' => $existing->category_id, 'brand' => 'Fendt', 'model_name' => 'M5-111',
            ])
            ->assertSessionHasNoErrors();
    }

    public function test_equipment_model_requires_existing_category(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.equipment-models.store'), ['category_id' => 999, 'brand' => 'Kubota', 'model_name' => 'X'])
            ->assertSessionHasErrors('category_id');
    }

    public function test_cannot_delete_equipment_model_with_machines(): void
    {
        $machine = Machine::factory()->create();

        $this->actingAs($this->admin)
            ->delete(route('admin.equipment-models.destroy', $machine->equipmentModel))
            ->assertSessionHas('error');

        $this->assertModelExists($machine->equipmentModel);
    }

    // ---------- Autorização ----------

    public function test_cliente_cannot_access_admin_categories(): void
    {
        $cliente = User::factory()->cliente()->create();
        $category = Category::factory()->create();

        $this->actingAs($cliente)->get(route('admin.categories.index'))->assertForbidden();
        $this->actingAs($cliente)->post(route('admin.categories.store'), ['type' => 'X'])->assertForbidden();
        $this->actingAs($cliente)->delete(route('admin.categories.destroy', $category))->assertForbidden();
        $this->actingAs($cliente)->get(route('admin.locations.index'))->assertForbidden();
        $this->actingAs($cliente)->get(route('admin.equipment-models.index'))->assertForbidden();

        $this->assertModelExists($category);
    }
}
