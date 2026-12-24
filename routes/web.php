<?php

use App\Http\Controllers\App\ArrendamientosController;
use App\Http\Controllers\App\DashboardController;
use App\Livewire\PublicFlights;
use Illuminate\Support\Facades\Route;

Route::get('/', PublicFlights::class);

Route::middleware(['auth'])->prefix('app')->name('app.')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    // Módulo 1: Arrendamientos NAABOL
    Route::prefix('arrendamientos-naabol')->name('arrendamientos.')->group(function () {
        Route::get('/', [ArrendamientosController::class, 'index'])->name('index');
        Route::post('/mes', [ArrendamientosController::class, 'saveMonth'])->name('save-month');
        Route::post('/toggle-estado', [ArrendamientosController::class, 'toggleEstado'])->name('toggle-estado');
        Route::post('/aeropuertos', [ArrendamientosController::class, 'storeAeropuerto'])->name('store-aeropuerto');
        Route::post('/espacios', [ArrendamientosController::class, 'saveEspacio'])->name('save-espacio');
        Route::post('/espacios/{espacio}/toggle', [ArrendamientosController::class, 'toggleEspacio'])->name('toggle-espacio');
    });
});
