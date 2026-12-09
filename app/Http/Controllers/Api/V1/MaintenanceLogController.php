<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MaintenanceLogRequest;
use App\Http\Resources\MaintenanceLogResource;
use App\Models\Machine;
use App\Models\MaintenanceLog;
use App\Services\MaintenanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * API v1 de manutenções (RF19, RF21). Só admin.
 * Usa o mesmo MaintenanceService da parte web: recusa manutenções por cima de alugueres aprovados/ativos.
 */
class MaintenanceLogController extends Controller
{
    public function __construct(private MaintenanceService $maintenanceService)
    {
    }

    // Lista (mais recentes primeiro), com filtro opcional por máquina (?machine_id=1)
    public function index(Request $request): AnonymousResourceCollection
    {
        $machineId = $request->validate(['machine_id' => ['nullable', 'integer']])['machine_id'] ?? null;

        return MaintenanceLogResource::collection(
            MaintenanceLog::query()
                ->when($machineId, fn ($q, $id) => $q->where('machine_id', $id))
                ->orderByDesc('start_date')
                ->paginate(15)
                ->withQueryString()
        );
    }

    public function show(MaintenanceLog $maintenanceLog): MaintenanceLogResource
    {
        return new MaintenanceLogResource($maintenanceLog->load('machine'));
    }

    // Na API a máquina vem no corpo do pedido (machine_id), porque a rota não está dentro de /machines
    public function store(MaintenanceLogRequest $request): MaintenanceLogResource|JsonResponse
    {
        $machineId = $request->validate(['machine_id' => ['required', 'integer', 'exists:machines,id']])['machine_id'];

        try {
            $log = $this->maintenanceService->create(Machine::findOrFail($machineId), $request->validated());
        } catch (BusinessRuleException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return new MaintenanceLogResource($log);
    }

    public function update(MaintenanceLogRequest $request, MaintenanceLog $maintenanceLog): MaintenanceLogResource|JsonResponse
    {
        try {
            $this->maintenanceService->update($maintenanceLog, $request->validated());
        } catch (BusinessRuleException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return new MaintenanceLogResource($maintenanceLog->fresh());
    }

    public function destroy(MaintenanceLog $maintenanceLog): Response
    {
        $maintenanceLog->delete();

        return response()->noContent();
    }
}
