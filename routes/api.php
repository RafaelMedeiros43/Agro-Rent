<?php

use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\EquipmentModelController;
use App\Http\Controllers\Api\V1\LocationController;
use App\Http\Controllers\Api\V1\MachineController;
use App\Http\Controllers\Api\V1\MaintenanceLogController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\RentalController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

/*
 * API REST (RF21): /api/v1/<recurso-em-ingles>, autenticação com "Authorization: Bearer <token>".
 * O token (Sanctum) é criado na linha de comandos; ver o README.
 * Erros sempre em JSON (bootstrap/app.php): 401, 403, 404, 422. Nomes das rotas: api.v1.*
 */
Route::prefix('v1')->name('api.v1.')->middleware('auth:sanctum')->group(function () {

    // --- Tomas Couto: utilizador autenticado e utilizadores ---
    Route::get('me', [MeController::class, 'show'])->name('me');

    Route::apiResource('users', UserController::class)->middleware('role:admin');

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
    Route::apiResource('rentals', RentalController::class)->only(['index', 'store', 'show']);
    Route::post('rentals/{rental}/cancel', [RentalController::class, 'cancel'])->name('rentals.cancel');

    Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::get('payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');

    Route::middleware('role:admin')->group(function () {
        Route::apiResource('rentals', RentalController::class)->only(['update', 'destroy']);
        Route::post('rentals/{rental}/approve', [RentalController::class, 'approve'])->name('rentals.approve');
        Route::post('rentals/{rental}/reject', [RentalController::class, 'reject'])->name('rentals.reject');
        Route::post('rentals/{rental}/pickup', [RentalController::class, 'pickup'])->name('rentals.pickup');
        Route::post('rentals/{rental}/return', [RentalController::class, 'registerReturn'])->name('rentals.return');
        Route::patch('payments/{payment}/status', [PaymentController::class, 'updateStatus'])->name('payments.status');
    });
});
