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
use App\Support\BookingCalendar;
use App\Support\Format;
use Carbon\Carbon;
use Carbon\CarbonInterface;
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

        // A subcategoria (category_id) pertence sempre a um grupo: Máquinas ou Acessórios
        if (isset($filters['category_id'])) {
            $categoryGroup = Category::find($filters['category_id'])->is_accessory ? 'acessorios' : 'maquinas';

            if (! isset($filters['group'])) {
                // Só veio a subcategoria (ex.: link antigo): o grupo tira-se dela, para as abas ficarem certas
                $filters['group'] = $categoryGroup;
            } elseif ($filters['group'] !== $categoryGroup) {
                // Subcategoria de outro grupo (ex.: "Máquinas" + "Reboques"): ignora-se a subcategoria
                // e mostra-se o grupo inteiro, em vez de uma lista vazia que confundia o cliente
                unset($filters['category_id']);
            }
        }

        $machines = Machine::query()
            // Carrega já o modelo, a categoria e a localização (evita uma query por máquina: N+1)
            ->with(['equipmentModel.category', 'location'])
            // Filtros (Machine::scopeFilter, partilhado com a API)
            ->filter($filters)
            // Primeiro as disponíveis, depois as em manutenção e no fim as indisponíveis:
            // o cliente vê primeiro o que pode alugar já
            ->orderByRaw('CASE status WHEN ? THEN 0 WHEN ? THEN 1 ELSE 2 END', [
                MachineStatus::Disponivel->value,
                MachineStatus::Manutencao->value,
            ])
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
            // Subcategorias para as abas: em "Máquinas" ou "Acessórios" só as desse grupo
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
            'activeFilters' => $this->activeFilters($filters, $allModels, $locations),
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

        $blockedPeriods = $this->blockedPeriods($machine, $stay);

        // Primeiro dia livre a partir de hoje. Se for depois de hoje, a máquina está ocupada hoje
        // (aluguer ou manutenção) e o badge diz "Ocupada até ..." em vez do estado da frota.
        $freeFrom = $this->firstFreeDay($blockedPeriods, today());
        $busyUntil = $freeFrom->gt(today()) ? $freeFrom->copy()->subDay() : null;

        // "Primeira data livre": com datas em conflito, o primeiro dia (desde o início pedido)
        // em que cabem os mesmos dias seguidos; sem datas, o primeiro dia livre desde hoje.
        // Uma máquina indisponível não tem data livre.
        $nextFreeDate = null;
        if ($machine->status !== MachineStatus::Indisponivel) {
            $nextFreeDate = $stay && $conflict
                ? $this->firstFreeDay($blockedPeriods, $stay['start'], $stay['days'])
                : $freeFrom;
        }

        // Calendário: 1 mês, escolhido com ?mes=AAAA-MM (nunca antes do mês atual)
        $month = $this->calendarMonth($request->query('mes'));

        // "De" escolhido no calendário, ainda sem "Até" (o cliente mudou de mês para escolher o último dia)
        $pendingStart = $stay ? null : $this->validDate($request->query('start_date'));
        $keepDates = $stay['query'] ?? ($pendingStart ? ['start_date' => $pendingStart->toDateString()] : []);
        // Dias marcados a verde: o intervalo escolhido, ou só o "De"
        $selectedStart = $stay['start'] ?? $pendingStart;
        $selectedEnd = $stay['end'] ?? $pendingStart;

        return view('catalog.show', [
            'machine' => $machine,
            'blockedPeriods' => $blockedPeriods,
            'calendar' => BookingCalendar::months($month, 1, $blockedPeriods->all(), $selectedStart, $selectedEnd),
            'busyDates' => BookingCalendar::busyDates($blockedPeriods->all()),
            'pendingStart' => $pendingStart,
            // Setas do calendário: mantêm as datas escolhidas e voltam ao cartão do pedido
            'previousMonthUrl' => $month->gt(today()->startOfMonth())
                ? route('catalog.show', [$machine] + $keepDates + ['mes' => $month->copy()->subMonth()->format('Y-m')]).'#pedir'
                : null,
            'nextMonthUrl' => route('catalog.show', [$machine] + $keepDates + ['mes' => $month->copy()->addMonth()->format('Y-m')]).'#pedir',
            'stay' => $stay,
            'conflict' => $conflict,
            'currentMaintenance' => $currentMaintenance,
            'busyUntil' => $busyUntil,
            'nextFreeDate' => $nextFreeDate,
            // Os campos das datas não deixam escolher dias antes do primeiro dia livre
            'minDate' => $freeFrom->toDateString(),
            // Com conflito: as outras máquinas da mesma categoria livres nessas datas
            'otherMachinesUrl' => $stay && $conflict ? route('catalog.index', $stay['query'] + [
                'category_id' => $machine->equipmentModel->category_id,
                'group' => $machine->equipmentModel->category->is_accessory ? 'acessorios' : 'maquinas',
            ]) : null,
            // Só há total quando as datas estão livres
            'total' => $stay && ! $conflict ? $this->rentals->priceFor($machine, $stay['start'], $stay['end']) : null,
            // "Voltar" leva à pesquisa de onde o cliente veio (com os filtros), ou ao catálogo
            // (só se a página anterior for mesmo a lista /maquinas, não outro detalhe /maquinas/{id})
            'backUrl' => parse_url(url()->previous(), PHP_URL_PATH) === parse_url(route('catalog.index'), PHP_URL_PATH)
                ? url()->previous()
                : route('catalog.index'),
        ]);
    }

    /**
     * Uma data 'AAAA-MM-DD' válida e não passada, ou null.
     */
    private function validDate(mixed $value): ?Carbon
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            $date = Carbon::createFromFormat('!Y-m-d', $value);
        } catch (\Throwable) {
            return null;
        }

        return $date->lt(today()) ? null : $date;
    }

    /**
     * Primeiro mês do calendário a partir de ?mes=AAAA-MM.
     * Valor inválido ou no passado → mês atual.
     */
    private function calendarMonth(mixed $value): Carbon
    {
        $current = today()->startOfMonth();

        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}$/', $value)) {
            return $current;
        }

        try {
            $month = Carbon::createFromFormat('!Y-m', $value)->startOfMonth();
        } catch (\Throwable) {
            return $current;
        }

        return $month->lt($current) ? $current : $month;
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
     * O grupo e a subcategoria não entram: já se veem (e mudam-se) nas abas por cima da lista.
     */
    private function activeFilters(array $filters, Collection $models, Collection $locations): array
    {
        $labels = [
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
                $active[] = $this->activeFilter($text, collect($filters)->except($key)->all());
            }
        }

        // As duas datas são um só filtro
        if (isset($filters['start_date'], $filters['end_date'])) {
            $active[] = $this->activeFilter(
                'livre de '.Format::date(Carbon::parse($filters['start_date'])).' a '.Format::date(Carbon::parse($filters['end_date'])),
                collect($filters)->except(['start_date', 'end_date'])->all()
            );
        }

        return $active;
    }

    /**
     * Uma etiqueta de filtro: o texto, o URL da pesquisa sem esse filtro e quantos resultados
     * essa pesquisa teria ('count'), para o cliente saber o que ganha ao tirá-lo.
     * É uma query (COUNT) por filtro ativo; normalmente são poucos.
     */
    private function activeFilter(string $label, array $filtersWithoutIt): array
    {
        return [
            'label' => $label,
            'url' => route('catalog.index', $filtersWithoutIt),
            'count' => Machine::query()->filter($filtersWithoutIt)->count(),
        ];
    }

    /**
     * Primeiro dia (a partir de $from) em que a máquina fica livre $days dias seguidos.
     * Percorre os períodos ocupados, que vêm ordenados pela data de início:
     * se um período cai dentro da janela [candidato, candidato + dias − 1],
     * o candidato passa para o dia a seguir ao fim desse período.
     * Quando um período começa depois da janela, os seguintes também começam: pode parar.
     * Fica no controller porque só serve para mostrar datas; a regra do conflito continua
     * no AvailabilityService::conflictFor.
     */
    private function firstFreeDay(Collection $blockedPeriods, CarbonInterface $from, int $days = 1): Carbon
    {
        $candidate = Carbon::parse($from)->startOfDay();

        foreach ($blockedPeriods as $period) {
            $windowEnd = $candidate->copy()->addDays($days - 1);

            if ($period['start']->gt($windowEnd)) {
                break;
            }

            if ($period['end']->gte($candidate)) {
                $candidate = $period['end']->copy()->startOfDay()->addDay();
            }
        }

        return $candidate;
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
