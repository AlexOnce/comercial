<?php

use App\Http\Controllers\App\AnalisisController;
use App\Http\Controllers\App\ArrendamientosController;
use App\Http\Controllers\App\AuthController;
use App\Http\Controllers\App\CargaController;
use App\Http\Controllers\App\CombustibleController;
use App\Http\Controllers\App\ConfiguracionController;
use App\Http\Controllers\App\DashboardController;
use App\Http\Controllers\App\OperativaController;
use App\Http\Controllers\App\PasajerosController;
use App\Http\Controllers\App\PublicPortalController;
use App\Http\Controllers\App\SatController;
use App\Http\Controllers\App\SeguridadController;
use Illuminate\Support\Facades\Route;

// Portal Público (React + Inertia)
Route::get('/', PublicPortalController::class)->name('portal.public');

// Autenticación React + Inertia
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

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

    // Módulo 4: Control de Combustible
    Route::prefix('combustible')->name('combustible.')->group(function () {
        Route::get('/registro', [CombustibleController::class, 'registro'])->name('registro');
        Route::get('/vuelos-fecha', [CombustibleController::class, 'flightsForDate'])->name('vuelos-fecha');
        Route::post('/carga-rapida', [CombustibleController::class, 'saveBatch'])->name('carga-rapida');
        Route::post('/registro', [CombustibleController::class, 'store'])->name('registro.store');
        Route::put('/registro/{registro}', [CombustibleController::class, 'update'])->name('registro.update');
        Route::delete('/registro/{registro}', [CombustibleController::class, 'destroy'])->name('registro.destroy');

        Route::get('/tarifas', [CombustibleController::class, 'tarifas'])->name('tarifas');
        Route::post('/tarifas', [CombustibleController::class, 'storeTarifa'])->name('tarifas.store');
        Route::put('/tarifas/{tarifa}', [CombustibleController::class, 'updateTarifa'])->name('tarifas.update');
        Route::post('/tarifas/{tarifa}/igualar', [CombustibleController::class, 'equalizeTarifa'])->name('tarifas.igualar');
        Route::delete('/tarifas/{tarifa}', [CombustibleController::class, 'deleteTarifa'])->name('tarifas.destroy');

        Route::get('/reporte', [CombustibleController::class, 'reporte'])->name('reporte');
    });

    // Módulo 5: Gestión Operativa (Vuelos, Itinerarios y Contratos Chárter)
    Route::prefix('operativa')->name('operativa.')->group(function () {
        Route::get('/vuelos', [OperativaController::class, 'vuelos'])->name('vuelos');
        Route::post('/vuelos', [OperativaController::class, 'storeVuelo'])->name('vuelos.store');
        Route::put('/vuelos/{vuelo}', [OperativaController::class, 'updateVuelo'])->name('vuelos.update');
        Route::delete('/vuelos/{vuelo}', [OperativaController::class, 'destroyVuelo'])->name('vuelos.destroy');

        Route::get('/itinerarios', [OperativaController::class, 'itinerarios'])->name('itinerarios');
        Route::post('/itinerarios/generar', [OperativaController::class, 'generateSchedule'])->name('itinerarios.generar');
        Route::post('/itinerarios/tramo', [OperativaController::class, 'saveLeg'])->name('itinerarios.tramo.save');
        Route::post('/itinerarios/tramo/{leg}/toggle', [OperativaController::class, 'toggleLeg'])->name('itinerarios.tramo.toggle');
        Route::delete('/itinerarios/tramo/{leg}', [OperativaController::class, 'deleteLeg'])->name('itinerarios.tramo.delete');
        Route::get('/itinerarios/clonar-fecha', [OperativaController::class, 'cloneDateJson'])->name('itinerarios.clonar-fecha');
        Route::post('/itinerarios/lote-dia', [OperativaController::class, 'saveBatchDay'])->name('itinerarios.lote-dia');

        Route::get('/contratos-charter', [OperativaController::class, 'contratosCharter'])->name('charter');
        Route::post('/contratos-charter', [OperativaController::class, 'storeCharter'])->name('charter.store');
        Route::put('/contratos-charter/{contrato}', [OperativaController::class, 'updateCharter'])->name('charter.update');
        Route::delete('/contratos-charter/{contrato}', [OperativaController::class, 'destroyCharter'])->name('charter.destroy');
    });

    // Módulo 6A: Control de Pasajeros
    Route::prefix('pasajeros')->name('pasajeros.')->group(function () {
        Route::get('/registro', [PasajerosController::class, 'registro'])->name('registro');
        Route::get('/vuelo/{vuelo}', [PasajerosController::class, 'flightDetail'])->name('vuelo.detail');
        Route::post('/vuelo/{vuelo}', [PasajerosController::class, 'saveFlight'])->name('vuelo.save');
        Route::post('/pdf/preview', [PasajerosController::class, 'previewPdfs'])->name('pdf.preview');
        Route::post('/pdf/confirm', [PasajerosController::class, 'confirmPdfs'])->name('pdf.confirm');

        Route::get('/reporte', [PasajerosController::class, 'reporte'])->name('reporte');
    });

    // Módulo 6B: Análisis y KPIs
    Route::prefix('analisis')->name('analisis.')->group(function () {
        Route::get('/kpis', [AnalisisController::class, 'kpis'])->name('kpis');
        Route::get('/ocupacion', [AnalisisController::class, 'ocupacion'])->name('ocupacion');
        Route::get('/trafico-tarifas', [AnalisisController::class, 'traficoTarifas'])->name('trafico-tarifas');
        Route::get('/especiales', [AnalisisController::class, 'especiales'])->name('especiales');
        Route::get('/charter', [AnalisisController::class, 'charter'])->name('charter');
    });

    // Módulo 7A: Configuración Comercial (Rutas, Matriz Tarifaria y Catálogos Tarifarios)
    Route::prefix('configuracion')->name('configuracion.')->group(function () {
        Route::get('/rutas', [ConfiguracionController::class, 'rutas'])->name('rutas');
        Route::post('/rutas', [ConfiguracionController::class, 'storeRuta'])->name('rutas.store');
        Route::put('/rutas/{ruta}', [ConfiguracionController::class, 'updateRuta'])->name('rutas.update');
        Route::post('/rutas/orden', [ConfiguracionController::class, 'reorderRutas'])->name('rutas.reorder');
        Route::delete('/rutas/{ruta}', [ConfiguracionController::class, 'destroyRuta'])->name('rutas.destroy');

        Route::get('/matriz-tarifaria', [ConfiguracionController::class, 'matrizTarifaria'])->name('matriz');
        Route::post('/tarifas/celda', [ConfiguracionController::class, 'saveTarifaCell'])->name('tarifas.celda');

        Route::post('/grupos', [ConfiguracionController::class, 'storeGrupo'])->name('grupos.store');
        Route::put('/grupos/{grupo}', [ConfiguracionController::class, 'updateGrupo'])->name('grupos.update');
        Route::delete('/grupos/{grupo}', [ConfiguracionController::class, 'destroyGrupo'])->name('grupos.destroy');

        Route::post('/clases', [ConfiguracionController::class, 'storeClase'])->name('clases.store');
        Route::put('/clases/{clase}', [ConfiguracionController::class, 'updateClase'])->name('clases.update');
        Route::delete('/clases/{clase}', [ConfiguracionController::class, 'destroyClase'])->name('clases.destroy');

        Route::post('/tipos', [ConfiguracionController::class, 'storeTipo'])->name('tipos.store');
        Route::put('/tipos/{tipo}', [ConfiguracionController::class, 'updateTipo'])->name('tipos.update');
        Route::delete('/tipos/{tipo}', [ConfiguracionController::class, 'destroyTipo'])->name('tipos.destroy');
    });

    // Módulo 7B: Seguridad (Usuarios y Logs de Auditoría — Solo Admin)
    Route::prefix('seguridad')->name('seguridad.')->group(function () {
        Route::get('/usuarios', [SeguridadController::class, 'usuarios'])->name('usuarios');
        Route::post('/usuarios', [SeguridadController::class, 'storeUsuario'])->name('usuarios.store');
        Route::put('/usuarios/{usuario}', [SeguridadController::class, 'updateUsuario'])->name('usuarios.update');
        Route::delete('/usuarios/{usuario}', [SeguridadController::class, 'destroyUsuario'])->name('usuarios.destroy');

        Route::get('/auditoria', [SeguridadController::class, 'auditoria'])->name('auditoria');
    });
});
