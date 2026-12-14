<?php

namespace Database\Seeders;

use App\Enums\MachineStatus;
use App\Models\EquipmentModel;
use App\Models\Location;
use App\Models\Machine;
use App\Models\MaintenanceLog;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;

/**
 * 200 máquinas de demonstração e o seu histórico de manutenções (RNF03, RNF07).
 * Corre depois do CatalogSeeder e antes do RentalSeeder (Elemento C).
 */
class MachineSeeder extends Seeder
{
    public const TOTAL = 200;

    // Preço diário (€) por categoria: [mínimo, máximo]. Tudo entre 40 e 600 €.
    private const PRICE_RANGES = [
        'Tratores' => [80, 250],
        'Ceifeiras-debulhadoras' => [350, 600],
        'Pulverizadores' => [60, 180],
        'Enfardadeiras' => [90, 220],
        'Reboques' => [40, 90],
        'Motocultivadores' => [40, 70],
    ];

    // As primeiras máquinas ficam disponíveis: o RentalSeeder põe nelas os casos garantidos
    private const ALWAYS_AVAILABLE = 20;

    public function run(): void
    {
        $models = EquipmentModel::with('category')->get();
        $locations = Location::all();

        if ($models->isEmpty() || $locations->isEmpty()) {
            return; // o CatalogSeeder ainda não correu
        }

        for ($i = 0; $i < self::TOTAL; $i++) {
            $model = $models->random();
            [$min, $max] = self::PRICE_RANGES[$model->category->type] ?? [40, 600];

            // Machine::factory() gera a matrícula AA-00-AA única; aqui escolhe-se o resto
            $machine = Machine::factory()->create([
                'equipment_model_id' => $model->id,
                'location_id' => $locations[$i % $locations->count()]->id, // espalhadas por todas as ilhas
                'status' => $this->statusFor($i),
                'daily_price' => rand($min * 100, $max * 100) / 100,
            ]);

            $this->seedMaintenance($machine, $i);
        }
    }

    // Maioria disponível; algumas em manutenção ou indisponíveis (há sempre pelo menos uma de cada)
    private function statusFor(int $index): MachineStatus
    {
        if ($index < self::ALWAYS_AVAILABLE) {
            return MachineStatus::Disponivel;
        }
        if ($index === self::ALWAYS_AVAILABLE) {
            return MachineStatus::Manutencao;
        }
        if ($index === self::ALWAYS_AVAILABLE + 1) {
            return MachineStatus::Indisponivel;
        }

        $roll = rand(1, 100);

        return match (true) {
            $roll <= 85 => MachineStatus::Disponivel,
            $roll <= 95 => MachineStatus::Manutencao,
            default => MachineStatus::Indisponivel,
        };
    }

    /**
     * Manutenções de uma máquina.
     * O RentalSeeder cria alugueres entre hoje − 90 e hoje + 66 dias e não olha para as manutenções,
     * por isso as manutenções ficam fora dessa janela: histórico antigo (há 100 a 300 dias) e
     * manutenções marcadas para daqui a 75 a 120 dias. Assim os dados de demonstração não têm conflitos.
     */
    private function seedMaintenance(Machine $machine, int $index): void
    {
        // Máquina "Em manutenção": tem uma manutenção a decorrer (começou há 0–3 dias, acaba daqui a 4–12).
        // Estas máquinas não recebem alugueres no RentalSeeder, por isso não há conflitos.
        if ($machine->status === MachineStatus::Manutencao) {
            $this->createLog($machine, today()->subDays(rand(0, 3)), rand(4, 12));
        }

        // Cerca de 1 em cada 3 máquinas tem histórico
        if ($index % 3 === 0) {
            $count = rand(1, 2);
            for ($n = 0; $n < $count; $n++) {
                // Cada manutenção antiga num bloco de 100 dias diferente → não se sobrepõem entre si
                $start = today()->subDays(100 + $n * 100 + rand(10, 90));
                $this->createLog($machine, $start, rand(0, 4));
            }
        }

        // 1 em cada 10 máquinas tem uma manutenção marcada no futuro
        if ($index % 10 === 5) {
            $this->createLog($machine, today()->addDays(rand(75, 110)), rand(0, 4));
        }
    }

    private function createLog(Machine $machine, CarbonInterface $start, int $extraDays): void
    {
        MaintenanceLog::factory()->for($machine)->create([
            'start_date' => $start->toDateString(),
            'end_date' => $start->copy()->addDays($extraDays)->toDateString(),
        ]);
    }
}
