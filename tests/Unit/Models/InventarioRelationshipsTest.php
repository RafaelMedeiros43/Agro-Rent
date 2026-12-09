<?php

namespace Tests\Unit\Models;

use App\Enums\MachineStatus;
use App\Models\Category;
use App\Models\EquipmentModel;
use App\Models\Location;
use App\Models\Machine;
use App\Models\MaintenanceLog;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tabelas do inventário: relações Eloquent, casts, accessors e factories (Elemento B).
 */
class InventarioRelationshipsTest extends TestCase
{
    use RefreshDatabase;

    // Cria à mão um trator John Deere em Ponta Delgada
    private function makeMachine(array $attributes = []): Machine
    {
        $category = Category::create(['type' => 'Tratores', 'description' => 'Tratores agrícolas']);
        $model = EquipmentModel::create([
            'category_id' => $category->id,
            'brand' => 'John Deere',
            'model_name' => '6120M',
        ]);
        $location = Location::create(['name' => 'Ponta Delgada']);

        return Machine::create(array_merge([
            'equipment_model_id' => $model->id,
            'location_id' => $location->id,
            'license_plate' => 'AA-00-AA',
            'status' => MachineStatus::Disponivel,
            'image_paths' => [],
            'daily_price' => 120,
        ], $attributes));
    }

    public function test_machine_belongs_to_model_category_and_location(): void
    {
        $machine = $this->makeMachine();

        $this->assertSame('Tratores', $machine->equipmentModel->category->type);
        $this->assertSame('Ponta Delgada', $machine->location->name);
    }

    public function test_has_many_do_lado_contrario(): void
    {
        $machine = $this->makeMachine();
        $model = $machine->equipmentModel;

        $this->assertTrue($model->category->equipmentModels->first()->is($model));
        $this->assertTrue($model->machines->first()->is($machine));
        $this->assertTrue($machine->location->machines->first()->is($machine));
    }

    public function test_machine_casts(): void
    {
        $machine = $this->makeMachine(['image_paths' => ['a.jpg', 'b.jpg']])->fresh();

        $this->assertSame(['a.jpg', 'b.jpg'], $machine->image_paths);
        $this->assertSame(MachineStatus::Disponivel, $machine->status);
        $this->assertSame('120.00', $machine->daily_price);
    }

    public function test_display_name_junta_marca_e_modelo(): void
    {
        $this->assertSame('John Deere 6120M', $this->makeMachine()->display_name);
    }

    public function test_cover_image_usa_a_primeira_foto(): void
    {
        $machine = $this->makeMachine(['image_paths' => ['machines/a.jpg', 'machines/b.jpg']]);

        $this->assertStringEndsWith('/storage/machines/a.jpg', $machine->cover_image_url);
    }

    public function test_cover_image_sem_fotos_usa_placeholder(): void
    {
        $machine = $this->makeMachine(['image_paths' => []]);

        $this->assertStringContainsString('/images/placeholders/', $machine->cover_image_url);
    }

    public function test_maintenance_log_belongs_to_machine_and_casts_dates(): void
    {
        $machine = $this->makeMachine();
        $log = MaintenanceLog::create([
            'machine_id' => $machine->id,
            'start_date' => '2027-01-10',
            'end_date' => '2027-01-12',
            'reason' => 'Revisão anual',
            'cost' => 250.5,
        ])->fresh();

        $this->assertTrue($log->machine->is($machine));
        $this->assertTrue($machine->maintenanceLogs->first()->is($log));
        $this->assertSame('10/01/2027', $log->start_date->format('d/m/Y'));
        $this->assertSame('250.50', $log->cost);
    }

    public function test_apagar_maquina_apaga_as_manutencoes(): void
    {
        $machine = $this->makeMachine();
        MaintenanceLog::factory()->for($machine)->create();

        $machine->delete();

        $this->assertSame(0, MaintenanceLog::count());
    }

    public function test_nao_se_apaga_categoria_com_modelos(): void
    {
        $machine = $this->makeMachine();

        // A FK com restrictOnDelete impede apagar uma categoria que ainda tem modelos
        $this->expectException(QueryException::class);
        $machine->equipmentModel->category->delete();
    }

    public function test_matricula_e_unica(): void
    {
        $this->makeMachine();

        $this->expectException(QueryException::class);
        Machine::create([
            'equipment_model_id' => EquipmentModel::first()->id,
            'location_id' => Location::first()->id,
            'license_plate' => 'AA-00-AA',
            'status' => MachineStatus::Disponivel,
            'image_paths' => [],
            'daily_price' => 50,
        ]);
    }

    public function test_factories_criam_tudo_sozinhas(): void
    {
        $machine = Machine::factory()->status(MachineStatus::Manutencao)->create(['daily_price' => 100]);
        $log = MaintenanceLog::factory()->for($machine)->create();

        $this->assertSame(MachineStatus::Manutencao, $machine->fresh()->status);
        $this->assertSame('100.00', $machine->fresh()->daily_price);
        $this->assertMatchesRegularExpression('/^[A-Z]{2}-\d{2}-[A-Z]{2}$/', $machine->license_plate);
        $this->assertNotNull($machine->equipmentModel->category);
        $this->assertNotNull($machine->location);
        $this->assertTrue($log->end_date->gte($log->start_date));
    }
}
