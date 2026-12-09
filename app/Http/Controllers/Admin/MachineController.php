<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MachineStatus;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MachineRequest;
use App\Http\Requests\Admin\MachineStatusRequest;
use App\Models\EquipmentModel;
use App\Models\Location;
use App\Models\Machine;
use App\Services\MachineService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Administração de máquinas: CRUD com várias fotografias (RF07), estado manual (RF18)
 * e página de detalhe com o histórico de manutenções (RF19) e os alugueres da máquina.
 * As fotografias são tratadas no MachineService (o mesmo que a API usa).
 */
class MachineController extends Controller
{
    public function __construct(private MachineService $machineService)
    {
    }

    // Lista com pesquisa por matrícula e filtro por estado
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:20'],
            'status' => ['nullable', Rule::enum(MachineStatus::class)],
        ]);

        $machines = Machine::with(['equipmentModel', 'location'])
            ->when($filters['search'] ?? null, fn ($q, $search) => $q->where('license_plate', 'like', "%{$search}%"))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->orderBy('license_plate')
            ->paginate(15)
            ->withQueryString();

        return view('admin.machines.index', compact('machines', 'filters'));
    }

    public function create(): View
    {
        return view('admin.machines.create', $this->formOptions());
    }

    public function store(MachineRequest $request): RedirectResponse
    {
        $machine = $this->machineService->create(
            $request->safe()->except(['photos', 'remove_photos']),
            $request->file('photos', [])
        );

        return redirect()->route('admin.machines.show', $machine)->with('success', 'Máquina criada.');
    }

    // Detalhe: dados, fotografias, histórico completo de manutenções e alugueres
    public function show(Machine $machine): View
    {
        $machine->load(['equipmentModel.category', 'location']);

        return view('admin.machines.show', [
            'machine' => $machine,
            'maintenanceLogs' => $machine->maintenanceLogs()->orderByDesc('start_date')->get(),
            'rentals' => $machine->rentals()->with('user')->orderByDesc('start_date')->get(),
            'statuses' => MachineStatus::cases(),
        ]);
    }

    public function edit(Machine $machine): View
    {
        return view('admin.machines.edit', ['machine' => $machine] + $this->formOptions());
    }

    public function update(MachineRequest $request, Machine $machine): RedirectResponse
    {
        $this->machineService->update(
            $machine,
            $request->safe()->except(['photos', 'remove_photos']),
            $request->file('photos', []),
            $request->input('remove_photos', [])
        );

        return redirect()->route('admin.machines.show', $machine)->with('success', 'Máquina atualizada.');
    }

    public function destroy(Machine $machine): RedirectResponse
    {
        try {
            $this->machineService->delete($machine);
        } catch (BusinessRuleException $e) {
            // Tem alugueres: volta com a mensagem
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.machines.index')->with('success', 'Máquina removida.');
    }

    // Mudança manual de estado (RF18): disponível, em manutenção ou indisponível
    public function status(MachineStatusRequest $request, Machine $machine): RedirectResponse
    {
        $machine->update(['status' => $request->validated('status')]);

        return back()->with('success', 'Estado da máquina alterado para "'.$machine->status->label().'".');
    }

    // Opções dos selects do formulário
    private function formOptions(): array
    {
        return [
            'equipmentModels' => EquipmentModel::with('category')->orderBy('brand')->orderBy('model_name')->get()
                ->mapWithKeys(fn ($m) => [$m->id => "{$m->brand} {$m->model_name} ({$m->category->type})"])
                ->all(),
            'locations' => Location::orderBy('name')->pluck('name', 'id')->all(),
            'statuses' => collect(MachineStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all(),
        ];
    }
}
