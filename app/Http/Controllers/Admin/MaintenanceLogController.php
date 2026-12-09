<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MaintenanceLogRequest;
use App\Models\Machine;
use App\Models\MaintenanceLog;
use App\Services\MaintenanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Manutenções de uma máquina (RF19). Rotas aninhadas: /admin/maquinas/{machine}/manutencoes/...
 * O histórico aparece na página de detalhe da máquina (MachineController@show).
 */
class MaintenanceLogController extends Controller
{
    public function __construct(private MaintenanceService $maintenanceService)
    {
    }

    public function create(Machine $machine): View
    {
        return view('admin.maintenance.create', compact('machine'));
    }

    public function store(MaintenanceLogRequest $request, Machine $machine): RedirectResponse
    {
        try {
            $this->maintenanceService->create($machine, $request->validated());
        } catch (BusinessRuleException $e) {
            // Conflito com um aluguer: volta ao formulário com a mensagem e os dados escritos
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.machines.show', $machine)->with('success', 'Manutenção registada.');
    }

    public function edit(Machine $machine, MaintenanceLog $maintenance): View
    {
        $this->ensureBelongsTo($machine, $maintenance);

        return view('admin.maintenance.edit', compact('machine', 'maintenance'));
    }

    public function update(MaintenanceLogRequest $request, Machine $machine, MaintenanceLog $maintenance): RedirectResponse
    {
        $this->ensureBelongsTo($machine, $maintenance);

        try {
            $this->maintenanceService->update($maintenance, $request->validated());
        } catch (BusinessRuleException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.machines.show', $machine)->with('success', 'Manutenção atualizada.');
    }

    public function destroy(Machine $machine, MaintenanceLog $maintenance): RedirectResponse
    {
        $this->ensureBelongsTo($machine, $maintenance);

        $maintenance->delete();

        return redirect()->route('admin.machines.show', $machine)->with('success', 'Manutenção removida.');
    }

    // A manutenção do URL tem de ser desta máquina (senão alguém mudava o id e mexia noutra)
    private function ensureBelongsTo(Machine $machine, MaintenanceLog $maintenance): void
    {
        abort_unless((int) $maintenance->machine_id === (int) $machine->id, 404);
    }
}
