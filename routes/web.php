<?php

use App\Http\Controllers\App\DashboardController;
use App\Livewire\PublicFlights;
use Illuminate\Support\Facades\Route;

Route::get('/', PublicFlights::class);

Route::middleware(['auth'])->prefix('app')->name('app.')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
});
