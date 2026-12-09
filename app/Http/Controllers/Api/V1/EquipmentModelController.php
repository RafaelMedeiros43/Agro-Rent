<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EquipmentModelRequest;
use App\Http\Resources\EquipmentModelResource;
use App\Models\EquipmentModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * API v1 de modelos de equipamento (RF21). Ler: qualquer utilizador autenticado. Escrever: só admin.
 */
class EquipmentModelController extends Controller
{
    // Lista, com filtro opcional por categoria (?category_id=1)
    public function index(Request $request): AnonymousResourceCollection
    {
        $categoryId = $request->validate(['category_id' => ['nullable', 'integer']])['category_id'] ?? null;

        return EquipmentModelResource::collection(
            EquipmentModel::with('category')
                ->when($categoryId, fn ($q, $id) => $q->where('category_id', $id))
                ->orderBy('brand')->orderBy('model_name')
                ->paginate(15)
                ->withQueryString()
        );
    }

    public function show(EquipmentModel $equipmentModel): EquipmentModelResource
    {
        return new EquipmentModelResource($equipmentModel->load('category'));
    }

    public function store(EquipmentModelRequest $request): EquipmentModelResource
    {
        return new EquipmentModelResource(EquipmentModel::create($request->validated())->load('category'));
    }

    public function update(EquipmentModelRequest $request, EquipmentModel $equipmentModel): EquipmentModelResource
    {
        $equipmentModel->update($request->validated());

        return new EquipmentModelResource($equipmentModel->load('category'));
    }

    public function destroy(EquipmentModel $equipmentModel): Response|JsonResponse
    {
        if ($equipmentModel->machines()->exists()) {
            return response()->json(['message' => 'Não é possível remover: existem registos associados.'], 422);
        }

        $equipmentModel->delete();

        return response()->noContent();
    }
}
