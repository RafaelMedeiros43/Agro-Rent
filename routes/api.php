<?php

use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\EquipmentModelController;
use App\Http\Controllers\Api\V1\LocationController;
use App\Http\Controllers\Api\V1\MachineController;
use App\Http\Controllers\Api\V1\MaintenanceLogController;
use Illuminate\Support\Facades\Route;

/*
 * API REST v1 (RF21). O Laravel já junta o prefixo /api: os URLs ficam /api/v1/<recurso>.
 * Autenticação com token Auth0 (guard "api", configurado pelo Elemento A). Nomes das rotas: api.v1.*
 */
Route::prefix('v1')->name('api.v1.')->middleware('auth:api')->group(function () {

    // --- Tomas Couto: users ---

    // --- Miguel Matos: categories, equipment-models, locations, machines, maintenance-logs ---

    // Catálogo: qualquer utilizador autenticado pode ler
    Route::apiResource('categories', CategoryController::class)->only(['index', 'show']);
    Route::apiResource('equipment-models', EquipmentModelController::class)->only(['index', 'show']);
    Route::apiResource('locations', LocationController::class)->only(['index', 'show']);
    Route::apiResource('machines', MachineController::class)->only(['index', 'show']);

    // Escrita no catálogo e manutenções: só o admin
    Route::middleware('role:admin')->group(function () {
        Route::apiResource('categories', CategoryController::class)->except(['index', 'show']);
        Route::apiResource('equipment-models', EquipmentModelController::class)->except(['index', 'show']);
        Route::apiResource('locations', LocationController::class)->except(['index', 'show']);
        Route::apiResource('machines', MachineController::class)->except(['index', 'show']);
        Route::apiResource('maintenance-logs', MaintenanceLogController::class);
    });

    // --- Rafael Medeiros: rentals, payments ---
});
