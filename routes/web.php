<?php

use App\Http\Controllers\CaseMovements\CaseMovementController;
use App\Http\Controllers\CaseParties\CasePartyController;
use App\Http\Controllers\LegalCases\LegalCaseController;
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

    // Processos — cadastro, partes por papel e linha do tempo de andamentos.
    Route::get('processos', [LegalCaseController::class, 'index'])->name('cases.index');
    Route::post('processos', [LegalCaseController::class, 'store'])->name('cases.store');
    Route::get('processos/{legal_case}', [LegalCaseController::class, 'show'])->name('cases.show');
    Route::put('processos/{legal_case}', [LegalCaseController::class, 'update'])->name('cases.update');
    Route::delete('processos/{legal_case}', [LegalCaseController::class, 'destroy'])->name('cases.destroy');

    Route::post('processos/{legal_case}/partes', [CasePartyController::class, 'store'])->name('cases.parties.store');
    Route::delete('processos/{legal_case}/partes/{caseParty}', [CasePartyController::class, 'destroy'])->name('cases.parties.destroy');

    Route::post('processos/{legal_case}/andamentos', [CaseMovementController::class, 'store'])->name('cases.movements.store');
    Route::delete('processos/{legal_case}/andamentos/{caseMovement}', [CaseMovementController::class, 'destroy'])->name('cases.movements.destroy');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
