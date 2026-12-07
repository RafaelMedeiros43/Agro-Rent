<?php

use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;



Route::get('/', [HomeController::class, 'index'])->name('home');

// --- Tomas Couto: autenticação, perfil, utilizadores, dashboard ---

// --- Miguel Matos catálogo, máquinas, categorias, modelos, localizações, manutenções ---

// --- Rafael Medeiros: carrinho, alugueres, pagamentos ---
