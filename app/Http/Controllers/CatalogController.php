<?php

namespace App\Http\Controllers;

use App\Enums\MachineStatus;
use App\Http\Requests\CatalogFilterRequest;
use App\Models\Category;
use App\Models\EquipmentModel;
use App\Models\Location;
use App\Models\Machine;
use App\Services\AvailabilityService;
use App\Services\RentalService;
use App\Support\Format;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Catálogo público de máquinas (RF08, RF09). Não precisa de login.
 */
class CatalogController extends Controller
{
    public function __construct(
        private RentalService $rentals,
        private AvailabilityService $availability,
    ) {}

    // Lista de máquinas com filtros, ordem e paginação (12 por página)
    public function index(CatalogFilterRequest $request): View
    {
        $filters = $request->validated();

        $machines = Machine::query()
            // Carrega já o modelo, a categoria e a localização (evita uma query por máquina: N+1)
            ->with(['equipmentModel.category', 'location'])
            // Filtros (Machine::scopeFilter, partilhado com a API)
            ->filter($filters)
            // As indisponíveis ficam no fim: o cliente vê primeiro o que pode alugar
            ->orderByRaw('status = ?', [MachineStatus::Indisponivel->value])
            // Ordem escolhida pelo cliente; por omissão, o preço mais baixo primeiro
            ->when(($filters['sort'] ?? 'preco') === 'preco', fn ($q) => $q->orderBy('daily_price'))
            ->when(($filters['sort'] ?? null) === 'preco_desc', fn ($q) => $q->orderByDesc('daily_price'))
            ->orderBy('id')
            ->paginate(12)
            ->withQueryString(); // os links das páginas mantêm os filtros

        // Opções dos filtros. As marcas saem da lista de modelos (poupa uma query).
        $allModels = EquipmentModel::orderBy('brand')->orderBy('model_name')->get();
        // Com uma marca escolhida, o filtro "Modelo" só mostra os modelos dessa marca
        $equipmentModels = isset($filters['brand']) ? $allModels->where('brand', $filters['brand'])->values() : $allModels;

        $categories = Category::query()
            // Em "Máquinas" ou "Acessórios", o filtro de categoria só mostra as categorias desse grupo
            ->when($filters['group'] ?? null, fn ($q, $group) => $q->where('is_accessory', $group === 'acessorios'))
            ->orderBy('type')
            ->get();
        $locations = Location::orderBy('name')->get();

        return view('catalog.index', [
            'machines' => $machines,
            'filters' => $filters,
            'categories' => $categories,
            'brands' => $allModels->pluck('brand')->unique()->values(),
            'equipmentModels' => $equipmentModels,
            // Ilhas para o filtro principal; as localizações (em "Mais filtros") só as da ilha escolhida
            'islands' => array_values(array_unique(Location::ISLANDS)),
            'locations' => isset($filters['island'])
                ? $locations->filter(fn ($l) => $l->island === $filters['island'])->values()
                : $locations,
            'stay' => $this->stay($filters['start_date'] ?? null, $filters['end_date'] ?? null),
            'activeFilters' => $this->activeFilters($filters, $categories, $allModels, $locations),
        ]);
    }

    // Detalhe de uma máquina: fotografias, características, preço, total para as datas e períodos ocupados
    public function show(Request $request, Machine $machine): View
    {
        $machine->load(['equipmentModel.category', 'location']);

        // As datas vêm no link do catálogo; se forem inválidas, ignoram-se (o formulário pede-as outra vez)
        $stay = $this->stay($request->query('start_date'), $request->query('end_date'));

        // Com datas: estão livres? Usa a mesma regra do carrinho (AvailabilityService::conflictFor)
        $conflict = $stay ? $this->availability->conflictFor($machine, $stay['start'], $stay['end']) : null;

        // Manutenção a decorrer hoje (para dizer "em manutenção até dd/mm/aaaa")
        $currentMaintenance = $machine->maintenanceLogs()
            ->whereDate('start_date', '<=', today())
            ->whereDate('end_date', '>=', today())
            ->orderByDesc('end_date')
            ->first();

        return view('catalog.show', [
            'machine' => $machine,
            'blockedPeriods' => $this->blockedPeriods($machine, $stay),
            'stay' => $stay,
            'conflict' => $conflict,
            'currentMaintenance' => $currentMaintenance,
            // Só há total quando as datas estão livres
            'total' => $stay && ! $conflict ? $this->rentals->priceFor($machine, $stay['start'], $stay['end']) : null,
            // "Voltar" leva à pesquisa de onde o cliente veio (com os filtros), ou ao catálogo
            'backUrl' => str_starts_with(url()->previous(), route('catalog.index')) ? url()->previous() : route('catalog.index'),
        ]);
    }

    /**
     * Período pedido: ['start', 'end', 'days', 'query'] ou null se as datas faltarem ou forem inválidas
     * (formato errado, início no passado ou fim antes do início).
     */
    private function stay(mixed $start, mixed $end): ?array
    {
        if (! is_string($start) || ! is_string($end)) {
            return null;
        }

        try {
            $startDate = Carbon::createFromFormat('!Y-m-d', $start);
            $endDate = Carbon::createFromFormat('!Y-m-d', $end);
        } catch (\Throwable) {
            return null;
        }

        if ($startDate->lt(today()) || $endDate->lt($startDate)) {
            return null;
        }

        return [
            'start' => $startDate,
            'end' => $endDate,
            'days' => $this->rentals->days($startDate, $endDate),
            // Para pôr nos links: ['start_date' => ..., 'end_date' => ...]
            'query' => ['start_date' => $start, 'end_date' => $end],
        ];
    }

    /**
     * Filtros ativos, para mostrar como etiquetas que se podem tirar:
     * cada um com o texto e o URL da mesma pesquisa sem esse filtro.
     */
    private function activeFilters(array $filters, Collection $categories, Collection $models, Collection $locations): array
    {
        $labels = [
            'category_id' => fn ($id) => $categories->firstWhere('id', $id)?->type,
            'island' => fn ($island) => "ilha: {$island}",
            'brand' => fn ($brand) => $brand,
            'equipment_model_id' => fn ($id) => ($m = $models->firstWhere('id', $id)) ? "{$m->brand} {$m->model_name}" : null,
            'location_id' => fn ($id) => $locations->firstWhere('id', $id)?->label,
            'min_price' => fn ($v) => 'desde '.Format::money($v).'/dia',
            'max_price' => fn ($v) => 'até '.Format::money($v).'/dia',
        ];

        $active = [];
        foreach ($labels as $key => $label) {
            if (isset($filters[$key]) && ($text = $label($filters[$key]))) {
                $active[] = ['label' => $text, 'url' => route('catalog.index', collect($filters)->except($key)->all())];
            }
        }

        // As duas datas são um só filtro
        if (isset($filters['start_date'], $filters['end_date'])) {
            $active[] = [
                'label' => 'livre de '.Format::date(Carbon::parse($filters['start_date'])).' a '.Format::date(Carbon::parse($filters['end_date'])),
                'url' => route('catalog.index', collect($filters)->except(['start_date', 'end_date'])->all()),
            ];
        }

        return $active;
    }

    /**
     * Períodos em que a máquina não pode ser alugada, de hoje em diante:
     * alugueres aprovados/ativos e manutenções, ordenados pela data de início.
     * Com datas escolhidas, marca os períodos que se sobrepõem ('overlaps').
     */
    private function blockedPeriods(Machine $machine, ?array $stay = null): Collection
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

        return $rentals->concat($maintenance)
            ->map(fn ($period) => $period + [
                'overlaps' => $stay && $period['start']->lte($stay['end']) && $period['end']->gte($stay['start']),
            ])
            ->sortBy('start')
            ->values();
    }
}
