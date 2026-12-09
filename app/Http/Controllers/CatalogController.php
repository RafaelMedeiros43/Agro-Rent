<?php

namespace App\Http\Controllers;

use App\Http\Requests\CatalogFilterRequest;
use App\Models\Category;
use App\Models\EquipmentModel;
use App\Models\Location;
use App\Models\Machine;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Catálogo público de máquinas (RF08, RF09). Não precisa de login.
 */
class CatalogController extends Controller
{
    // Lista de máquinas com filtros e paginação (12 por página)
    public function index(CatalogFilterRequest $request): View
    {
        $filters = $request->validated();

        $machines = Machine::query()
            // Carrega já o modelo, a categoria e a localização (evita uma query por máquina: N+1)
            ->with(['equipmentModel.category', 'location'])
            ->when($filters['category_id'] ?? null, fn (Builder $q, $id) => $q->whereHas('equipmentModel', fn (Builder $m) => $m->where('category_id', $id)))
            ->when($filters['brand'] ?? null, fn (Builder $q, $brand) => $q->whereHas('equipmentModel', fn (Builder $m) => $m->where('brand', $brand)))
            ->when($filters['equipment_model_id'] ?? null, fn (Builder $q, $id) => $q->where('equipment_model_id', $id))
            ->when($filters['location_id'] ?? null, fn (Builder $q, $id) => $q->where('location_id', $id))
            ->when($filters['min_price'] ?? null, fn (Builder $q, $min) => $q->where('daily_price', '>=', $min))
            ->when($filters['max_price'] ?? null, fn (Builder $q, $max) => $q->where('daily_price', '<=', $max))
            // Com datas, só as máquinas livres nesse período (mesma regra do AvailabilityService, do Elemento C)
            ->when(isset($filters['start_date'], $filters['end_date']), fn (Builder $q) => $q->availableBetween(
                Carbon::parse($filters['start_date']),
                Carbon::parse($filters['end_date'])
            ))
            ->orderBy('id')
            ->paginate(12)
            ->withQueryString(); // os links das páginas mantêm os filtros

        // Opções dos filtros. As marcas saem da lista de modelos (poupa uma query).
        $equipmentModels = EquipmentModel::orderBy('brand')->orderBy('model_name')->get();

        return view('catalog.index', [
            'machines' => $machines,
            'filters' => $filters,
            'categories' => Category::orderBy('type')->get(),
            'brands' => $equipmentModels->pluck('brand')->unique()->values(),
            'equipmentModels' => $equipmentModels,
            'locations' => Location::orderBy('name')->get(),
        ]);
    }

    // Detalhe de uma máquina: fotografias, características, preço e períodos ocupados
    public function show(Machine $machine): View
    {
        $machine->load(['equipmentModel.category', 'location']);

        return view('catalog.show', [
            'machine' => $machine,
            'blockedPeriods' => $this->blockedPeriods($machine),
        ]);
    }

    /**
     * Períodos em que a máquina não pode ser alugada, de hoje em diante:
     * alugueres aprovados/ativos e manutenções, ordenados pela data de início.
     */
    private function blockedPeriods(Machine $machine): Collection
    {
        $rentals = $machine->rentals()
            ->blocking()
            ->whereDate('end_date', '>=', today())
            ->get()
            ->map(fn ($rental) => [
                'start' => $rental->start_date,
                'end' => $rental->end_date,
                'reason' => 'Alugada',
            ]);

        $maintenance = $machine->maintenanceLogs()
            ->whereDate('end_date', '>=', today())
            ->get()
            ->map(fn ($log) => [
                'start' => $log->start_date,
                'end' => $log->end_date,
                'reason' => 'Manutenção',
            ]);

        return $rentals->concat($maintenance)->sortBy('start')->values();
    }
}
