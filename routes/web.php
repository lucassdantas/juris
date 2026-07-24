<?php

use App\Http\Controllers\People\CompanyLookupController;
use App\Http\Controllers\People\PersonController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('welcome');
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', function () {
        return Inertia::render('dashboard');
    })->name('dashboard');

    // Pessoas — clientes, partes contrárias, advogados externos, peritos.
    Route::get('pessoas', [PersonController::class, 'index'])->name('people.index');
    Route::post('pessoas', [PersonController::class, 'store'])->name('people.store');
    Route::put('pessoas/{person}', [PersonController::class, 'update'])->name('people.update');
    Route::delete('pessoas/{person}', [PersonController::class, 'destroy'])->name('people.destroy');

    Route::post('pessoas/consultar-cnpj', CompanyLookupController::class)
        ->middleware('throttle:20,1')
        ->name('people.company-lookup');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
