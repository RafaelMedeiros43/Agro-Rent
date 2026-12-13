<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\ApiTokenController;
use App\Http\Controllers\Admin\EquipmentModelController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\MachineController;
use App\Http\Controllers\Admin\MaintenanceLogController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\RentalController as AdminRentalController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MyPaymentsController;
use App\Http\Controllers\MyRentalsController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;



Route::get('/', [HomeController::class, 'index'])->name('home');

// --- Tomas Couto: autenticação, perfil, utilizadores, dashboard ---

// Entrar, sair, registar e recuperar a palavra-passe (Laravel Breeze)
require __DIR__.'/auth.php';

// Perfil (RF05): sem profile.completed, porque é aqui que se completa o perfil
Route::middleware('auth')->group(function () {
    Route::get('/perfil', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/perfil/editar', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/perfil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/perfil/palavra-passe', [ProfileController::class, 'updatePassword'])->name('profile.password');
});

// Dashboard (RF20) e página "Token da API" (RF21)
Route::middleware(['auth', 'profile.completed'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/token-api', [ApiTokenController::class, 'show'])->name('api-token.show');
    Route::post('/token-api', [ApiTokenController::class, 'store'])->name('api-token.store');
    Route::delete('/token-api', [ApiTokenController::class, 'destroy'])->name('api-token.destroy');
});

// --- Miguel Matos catálogo, máquinas, categorias, modelos, localizações, manutenções ---

// Catálogo público (RF08, RF09): não precisa de login
Route::get('/maquinas', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/maquinas/{machine}', [CatalogController::class, 'show'])->name('catalog.show');

// Administração do catálogo (RF06): só o admin (middlewares do Elemento A)
// URLs em pt (/admin/categorias), nomes em inglês (admin.categories.index)
Route::prefix('admin')->name('admin.')->middleware(['auth', 'profile.completed', 'role:admin'])->group(function () {
    // Utilizadores (RF04, Elemento A): /admin/utilizadores
    Route::resource('utilizadores', AdminUserController::class)
        ->names('users')->parameters(['utilizadores' => 'user']);

    Route::resource('categorias', CategoryController::class)
        ->except('show')->names('categories')->parameters(['categorias' => 'category']);
    Route::resource('localizacoes', LocationController::class)
        ->except('show')->names('locations')->parameters(['localizacoes' => 'location']);
    Route::resource('modelos', EquipmentModelController::class)
        ->except('show')->names('equipment-models')->parameters(['modelos' => 'equipment_model']);

    // Máquinas (RF07) e mudança manual de estado (RF18)
    Route::resource('maquinas', MachineController::class)
        ->names('machines')->parameters(['maquinas' => 'machine']);
    Route::patch('maquinas/{machine}/estado', [MachineController::class, 'status'])->name('machines.status');

    // Manutenções de uma máquina (RF19): /admin/maquinas/{machine}/manutencoes/...
    Route::resource('maquinas.manutencoes', MaintenanceLogController::class)
        ->except(['index', 'show'])->names('machines.maintenance')
        ->parameters(['maquinas' => 'machine', 'manutencoes' => 'maintenance']);

    Route::get('alugueres', [AdminRentalController::class, 'index'])->name('rentals.index');
    Route::get('alugueres/{rental}', [AdminRentalController::class, 'show'])->name('rentals.show');
    Route::get('alugueres/{rental}/editar', [AdminRentalController::class, 'edit'])->name('rentals.edit');
    Route::put('alugueres/{rental}', [AdminRentalController::class, 'update'])->name('rentals.update');
    Route::patch('alugueres/{rental}/aprovar', [AdminRentalController::class, 'approve'])->name('rentals.approve');
    Route::patch('alugueres/{rental}/rejeitar', [AdminRentalController::class, 'reject'])->name('rentals.reject');
    Route::patch('alugueres/{rental}/levantamento', [AdminRentalController::class, 'pickup'])->name('rentals.pickup');
    Route::patch('alugueres/{rental}/devolucao', [AdminRentalController::class, 'registerReturn'])->name('rentals.return');
    Route::delete('alugueres/{rental}', [AdminRentalController::class, 'destroy'])->name('rentals.destroy');

    Route::get('pagamentos', [AdminPaymentController::class, 'index'])->name('payments.index');
    Route::get('pagamentos/{payment}', [AdminPaymentController::class, 'show'])->name('payments.show');
    Route::patch('pagamentos/{payment}/estado', [AdminPaymentController::class, 'updateStatus'])->name('payments.status');
});

// --- Rafael Medeiros: carrinho, alugueres, pagamentos ---
Route::middleware(['auth', 'profile.completed', 'role:cliente'])->group(function () {
    Route::get('/carrinho', [CartController::class, 'index'])->name('cart.index');
    Route::post('/carrinho', [CartController::class, 'add'])->name('cart.add');
    Route::delete('/carrinho/{index}', [CartController::class, 'remove'])->whereNumber('index')->name('cart.remove');
    Route::post('/carrinho/submeter', [CartController::class, 'submit'])->name('cart.submit');

    Route::get('/alugueres', [MyRentalsController::class, 'index'])->name('rentals.index');
    Route::get('/alugueres/{rental}', [MyRentalsController::class, 'show'])->name('rentals.show');
    Route::patch('/alugueres/{rental}/cancelar', [MyRentalsController::class, 'cancel'])->name('rentals.cancel');

    Route::get('/pagamentos', [MyPaymentsController::class, 'index'])->name('payments.index');
    Route::get('/pagamentos/{payment}', [MyPaymentsController::class, 'show'])->name('payments.show');
});
