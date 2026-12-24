<?php

use App\Http\Controllers\App\ArrendamientosController;
use App\Http\Controllers\App\CargaController;
use App\Http\Controllers\App\DashboardController;
use App\Http\Controllers\App\SatController;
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

    // Módulo 2: Servicios SAT
    Route::prefix('sat')->name('sat.')->group(function () {
        Route::get('/registro-diario', [SatController::class, 'registroDiario'])->name('registro');
        Route::post('/registro-diario', [SatController::class, 'saveDia'])->name('registro.save');
        Route::delete('/registro-diario', [SatController::class, 'deleteDia'])->name('registro.delete');
        Route::post('/registro-diario/mover', [SatController::class, 'moveDia'])->name('registro.move');

        Route::get('/reporte-mensual', [SatController::class, 'reporteMensual'])->name('reporte');

        Route::get('/configuracion', [SatController::class, 'configuracion'])->name('configuracion');
        Route::post('/configuracion/tarifas', [SatController::class, 'saveTarifas'])->name('configuracion.tarifas');
        Route::post('/configuracion/servicio-rapido', [SatController::class, 'quickNewService'])->name('configuracion.servicio-rapido');
        Route::post('/configuracion/tipo-cambio', [SatController::class, 'saveTipoCambio'])->name('configuracion.fx.save');
        Route::delete('/configuracion/tipo-cambio/{tipoCambio}', [SatController::class, 'deleteTipoCambio'])->name('configuracion.fx.delete');
        Route::post('/configuracion/tc-respaldo', [SatController::class, 'saveFallbackTc'])->name('configuracion.fx.fallback');
        Route::post('/configuracion/regional', [SatController::class, 'saveRegional'])->name('configuracion.regional');
        Route::post('/configuracion/categoria', [SatController::class, 'saveCategory'])->name('configuracion.categoria');
        Route::post('/configuracion/servicio', [SatController::class, 'saveService'])->name('configuracion.servicio');
    });

    // Módulo 3: Control de Carga
    Route::prefix('carga')->name('carga.')->group(function () {
        Route::get('/registro', [CargaController::class, 'registro'])->name('registro');
        Route::get('/mes-data', [CargaController::class, 'monthData'])->name('mes-data');
        Route::post('/mes', [CargaController::class, 'saveMonth'])->name('save-month');
        Route::get('/reporte', [CargaController::class, 'reporte'])->name('reporte');
    });
});
