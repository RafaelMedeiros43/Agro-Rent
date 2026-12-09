<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MachineStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MachineRequest;
use App\Http\Requests\Admin\MachineStatusRequest;
use App\Models\EquipmentModel;
use App\Models\Location;
use App\Models\Machine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Administração de máquinas: CRUD com várias fotografias (RF07), estado manual (RF18)
 * e página de detalhe com o histórico de manutenções (RF19) e os alugueres da máquina.
 */
class MachineController extends Controller
{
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
        $data = $request->safe()->except(['photos', 'remove_photos']);
        // Guarda cada fotografia em storage/app/public/machines e fica com o caminho
        $data['image_paths'] = $this->storePhotos($request->file('photos', []));

        $machine = Machine::create($data);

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
        $data = $request->safe()->except(['photos', 'remove_photos']);

        // Só se removem fotografias que são mesmo desta máquina (nunca um caminho qualquer vindo do formulário)
        $toRemove = array_values(array_intersect($machine->image_paths ?? [], $request->input('remove_photos', [])));
        $kept = array_values(array_diff($machine->image_paths ?? [], $toRemove));

        $data['image_paths'] = array_merge($kept, $this->storePhotos($request->file('photos', [])));
        $machine->update($data);

        // Os ficheiros só se apagam depois de a máquina estar gravada
        Storage::disk('public')->delete($toRemove);

        return redirect()->route('admin.machines.show', $machine)->with('success', 'Máquina atualizada.');
    }

    public function destroy(Machine $machine): RedirectResponse
    {
        // Uma máquina com alugueres (de qualquer estado) faz parte do histórico: não se apaga
        if ($machine->rentals()->exists()) {
            return back()->with('error', 'Não é possível remover: existem registos associados.');
        }

        $paths = $machine->image_paths ?? [];
        $machine->delete(); // as manutenções vão também (cascadeOnDelete)
        Storage::disk('public')->delete($paths);

        return redirect()->route('admin.machines.index')->with('success', 'Máquina removida.');
    }

    // Mudança manual de estado (RF18): disponível, em manutenção ou indisponível
    public function status(MachineStatusRequest $request, Machine $machine): RedirectResponse
    {
        $machine->update(['status' => $request->validated('status')]);

        return back()->with('success', 'Estado da máquina alterado para "'.$machine->status->label().'".');
    }

    /**
     * Guarda as fotografias no disco "public" e devolve os caminhos (ex.: machines/abc123.jpg).
     */
    private function storePhotos(array $photos): array
    {
        return array_map(fn ($photo) => $photo->store('machines', 'public'), $photos);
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
