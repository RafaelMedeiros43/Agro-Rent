<?php

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;



Route::get('/', [HomeController::class, 'index'])->name('home');

// --- Tomas Couto: autenticação, perfil, utilizadores, dashboard ---

// --- Miguel Matos catálogo, máquinas, categorias, modelos, localizações, manutenções ---

// Catálogo público (RF08, RF09): não precisa de login
Route::get('/maquinas', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/maquinas/{machine}', [CatalogController::class, 'show'])->name('catalog.show');

// --- Rafael Medeiros: carrinho, alugueres, pagamentos ---
