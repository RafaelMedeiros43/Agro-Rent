<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use Illuminate\Support\Facades\Route;

// Autenticação (Laravel Breeze): URLs em pt, nomes do Breeze (login, register, logout, password.*)

// Só para quem ainda não entrou
Route::middleware('guest')->group(function () {
    Route::get('registar', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('registar', [RegisteredUserController::class, 'store']);

    Route::get('entrar', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('entrar', [AuthenticatedSessionController::class, 'store']);

    // Recuperar a palavra-passe (RF02)
    Route::get('recuperar-palavra-passe', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('recuperar-palavra-passe', [PasswordResetLinkController::class, 'store'])->name('password.email');
    Route::get('nova-palavra-passe/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('nova-palavra-passe', [NewPasswordController::class, 'store'])->name('password.store');
});

Route::post('sair', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');
