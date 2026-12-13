<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MachineRequest;
use App\Http\Requests\CatalogFilterRequest;
use App\Http\Resources\MachineResource;
use App\Models\Machine;
use App\Services\MachineService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * API v1 de máquinas (RF21). Ler: qualquer utilizador autenticado, com os mesmos filtros do catálogo web.
 * Escrever: só admin; as fotografias vão em multipart/form-data (campo photos[]), como no formulário web.
 * Reutiliza o CatalogFilterRequest, o MachineRequest e o MachineService da parte web.
 */
class MachineController extends Controller
{
    public function __construct(private MachineService $machineService)
    {
    }

    public function index(CatalogFilterRequest $request): AnonymousResourceCollection
    {
        $machines = Machine::with(['equipmentModel.category', 'location'])
            ->filter($request->validated()) // mesmos filtros do catálogo web (Machine::scopeFilter)
            ->orderBy('id')
            ->paginate(12)
            ->withQueryString();

        return MachineResource::collection($machines);
    }

    public function show(Machine $machine): MachineResource
    {
        return new MachineResource($machine->load(['equipmentModel.category', 'location']));
    }

    public function store(MachineRequest $request): MachineResource
    {
        $machine = $this->machineService->create(
            $request->safe()->except(['photos', 'remove_photos']),
            $request->file('photos', [])
        );

        return new MachineResource($machine->load(['equipmentModel.category', 'location']));
    }

    public function update(MachineRequest $request, Machine $machine): MachineResource
    {
        $this->machineService->update(
            $machine,
            $request->safe()->except(['photos', 'remove_photos']),
            $request->file('photos', []),
            $request->input('remove_photos', [])
        );

        return new MachineResource($machine->load(['equipmentModel.category', 'location']));
    }

    public function destroy(Machine $machine): Response|JsonResponse
    {
        try {
            $this->machineService->delete($machine);
        } catch (BusinessRuleException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->noContent();
    }
}
