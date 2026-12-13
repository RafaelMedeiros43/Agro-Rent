<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LocationRequest;
use App\Http\Resources\LocationResource;
use App\Models\Location;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * API v1 de localizações (RF21). Ler: qualquer utilizador autenticado. Escrever: só admin.
 */
class LocationController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return LocationResource::collection(
            Location::withCount('machines')->orderBy('name')->paginate(15)
        );
    }

    public function show(Location $location): LocationResource
    {
        return new LocationResource($location->loadCount('machines'));
    }

    public function store(LocationRequest $request): LocationResource
    {
        return new LocationResource(Location::create($request->validated()));
    }

    public function update(LocationRequest $request, Location $location): LocationResource
    {
        $location->update($request->validated());

        return new LocationResource($location);
    }

    public function destroy(Location $location): Response|JsonResponse
    {
        if ($location->machines()->exists()) {
            return response()->json(['message' => 'Não é possível remover: existem registos associados.'], 422);
        }

        $location->delete();

        return response()->noContent();
    }
}
