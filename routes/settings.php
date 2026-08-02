<?php

use App\Http\Controllers\Settings\HolidayController;
use App\Http\Controllers\Settings\PasswordController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\WorkspaceExportController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware('auth')->group(function () {
    Route::redirect('settings', 'settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('settings/password', [PasswordController::class, 'update'])->name('password.update');

    // Feriados do escritório (estaduais, municipais e portarias do tribunal).
    // Alterar esta lista muda as datas que o motor de prazos calcula.
    Route::get('settings/feriados', [HolidayController::class, 'index'])->name('holidays.index');
    Route::post('settings/feriados', [HolidayController::class, 'store'])->name('holidays.store');
    Route::delete('settings/feriados/{holiday}', [HolidayController::class, 'destroy'])->name('holidays.destroy');

    Route::get('settings/appearance', function () {
        return Inertia::render('settings/appearance');
    })->name('appearance');

    // Exportação de dados do workspace (LGPD, portabilidade) — distinto do
    // backup de infraestrutura do ADR 006: aqui é o escritório baixando os
    // próprios dados, não o operador restaurando um desastre.
    Route::get('settings/exportacoes', [WorkspaceExportController::class, 'index'])->name('exports.index');
    Route::post('settings/exportacoes', [WorkspaceExportController::class, 'store'])
        ->middleware('throttle:1,60')
        ->name('exports.store');
    Route::get('settings/exportacoes/{workspace_export}/download', [WorkspaceExportController::class, 'download'])->name('exports.download');
});
