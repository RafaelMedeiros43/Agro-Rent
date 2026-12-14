<?php

namespace Tests\Feature;

use App\Enums\MachineStatus;
use App\Models\Category;
use App\Models\EquipmentModel;
use App\Models\Location;
use App\Models\Machine;
use App\Models\MaintenanceLog;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\MachineSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Seeders do inventário (Elemento B): catálogo, 200 máquinas e manutenções (RNF03, RNF07).
 */
class InventarioSeederTest extends TestCase
{
    use RefreshDatabase;

    private const CATEGORIES = [
        'Tratores', 'Ceifeiras-debulhadoras', 'Pulverizadores', 'Enfardadeiras', 'Reboques', 'Motocultivadores',
    ];

    private function seedInventory(): void
    {
        $this->seed([CatalogSeeder::class, MachineSeeder::class]);
    }

    public function test_catalogo_tem_categorias_marcas_e_localizacoes(): void
    {
        $this->seed(CatalogSeeder::class);

        $this->assertEqualsCanonicalizing(self::CATEGORIES, Category::pluck('type')->all());
        $this->assertEqualsCanonicalizing(
            ['John Deere', 'New Holland', 'Kubota', 'Fendt', 'Claas', 'Massey Ferguson'],
            EquipmentModel::distinct()->pluck('brand')->all()
        );
        $this->assertEqualsCanonicalizing(
            ['Ponta Delgada', 'Ribeira Grande', 'Lagoa', 'Angra do Heroísmo', 'Horta', 'Vila do Porto'],
            Location::pluck('name')->all()
        );

        // Todas as categorias têm modelos
        foreach (Category::withCount('equipmentModels')->get() as $category) {
            $this->assertGreaterThan(0, $category->equipment_models_count, "Sem modelos: {$category->type}");
        }
    }

    public function test_reboques_pulverizadores_e_enfardadeiras_sao_acessorios(): void
    {
        $this->seed(CatalogSeeder::class);

        $this->assertEqualsCanonicalizing(
            ['Pulverizadores', 'Enfardadeiras', 'Reboques'],
            Category::accessories()->pluck('type')->all()
        );
        $this->assertEqualsCanonicalizing(
            ['Tratores', 'Ceifeiras-debulhadoras', 'Motocultivadores'],
            Category::machinery()->pluck('type')->all()
        );
    }

    public function test_catalog_seeder_pode_correr_duas_vezes(): void
    {
        $this->seed(CatalogSeeder::class);
        $this->seed(CatalogSeeder::class);

        $this->assertSame(6, Category::count());
        $this->assertSame(6, Location::count());
    }

    public function test_cada_categoria_tem_imagem_de_exemplo(): void
    {
        foreach (self::CATEGORIES as $type) {
            $this->assertFileExists(public_path('images/placeholders/'.Str::slug($type).'.svg'));
        }
    }

    public function test_ha_200_maquinas_validas(): void
    {
        $this->seedInventory();

        $this->assertGreaterThanOrEqual(200, Machine::count());

        // Matrículas no formato AA-00-AA e todas diferentes
        $plates = Machine::pluck('license_plate');
        $this->assertSame($plates->count(), $plates->unique()->count());
        foreach ($plates as $plate) {
            $this->assertMatchesRegularExpression('/^[A-Z]{2}-\d{2}-[A-Z]{2}$/', $plate);
        }

        // Preço diário entre 40 e 600 €
        $this->assertGreaterThanOrEqual(40, Machine::min('daily_price'));
        $this->assertLessThanOrEqual(600, Machine::max('daily_price'));

        // Há máquinas em todos os estados
        foreach (MachineStatus::cases() as $status) {
            $this->assertTrue(Machine::where('status', $status)->exists(), "Falta uma máquina {$status->value}");
        }

        // As máquinas estão espalhadas por todas as localizações
        $this->assertSame(6, Machine::distinct()->count('location_id'));
    }

    public function test_primeiras_maquinas_estao_disponiveis(): void
    {
        // O RentalSeeder (C) põe casos garantidos nas primeiras máquinas: têm de poder ser alugadas
        $this->seedInventory();

        $firstStatuses = Machine::orderBy('id')->limit(20)->pluck('status');
        $this->assertTrue($firstStatuses->every(fn ($s) => $s === MachineStatus::Disponivel));
    }

    public function test_maquinas_em_manutencao_tem_uma_manutencao_a_decorrer(): void
    {
        $this->seedInventory();

        // O estado "Em manutenção" tem de bater certo com o histórico: há uma manutenção que inclui hoje
        $inMaintenance = Machine::where('status', MachineStatus::Manutencao)->get();
        $this->assertNotEmpty($inMaintenance);
        foreach ($inMaintenance as $machine) {
            $this->assertTrue(
                $machine->maintenanceLogs()->whereDate('start_date', '<=', today())->whereDate('end_date', '>=', today())->exists(),
                "A máquina {$machine->id} está em manutenção sem manutenção registada"
            );
        }
    }

    public function test_manutencoes_ficam_fora_da_janela_dos_alugueres(): void
    {
        $this->seedInventory();

        $this->assertGreaterThan(0, MaintenanceLog::count());
        // Há histórico (passado) e manutenções marcadas (futuro)
        $this->assertTrue(MaintenanceLog::where('end_date', '<', today())->exists());
        $this->assertTrue(MaintenanceLog::where('start_date', '>', today())->exists());

        // O RentalSeeder cria alugueres entre hoje − 90 e hoje + 66 dias: nenhuma manutenção pode tocar nesse período
        // (exceto as das máquinas "Em manutenção", que não recebem alugueres)
        $windowStart = today()->subDays(90);
        $windowEnd = today()->addDays(66);
        $overlapping = MaintenanceLog::whereHas('machine', fn ($q) => $q->where('status', '!=', MachineStatus::Manutencao))
            ->whereDate('start_date', '<=', $windowEnd)
            ->whereDate('end_date', '>=', $windowStart)
            ->count();
        $this->assertSame(0, $overlapping);

        foreach (MaintenanceLog::all() as $log) {
            $this->assertTrue($log->end_date->gte($log->start_date));
        }
    }
}
