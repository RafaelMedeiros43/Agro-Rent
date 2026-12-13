<?php

use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

/*
 * API REST (RF21): /api/v1/<recurso-em-ingles>, autenticação com "Authorization: Bearer <token>".
 * O token é gerado na página "Token da API" do site (Sanctum).
 * Erros sempre em JSON (bootstrap/app.php): 401, 403, 404, 422.
 */
Route::prefix('v1')->name('api.v1.')->middleware('auth:sanctum')->group(function () {

    // --- Tomas Couto: utilizador autenticado e utilizadores ---
    Route::get('me', [MeController::class, 'show'])->name('me');

    Route::apiResource('users', UserController::class)->middleware('role:admin');

    // --- Miguel Matos: catálogo, máquinas ---

    // --- Rafael Medeiros: alugueres, pagamentos ---
});
