<?php

use App\Http\Controllers\Process\ProcessController;
use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', function () {
        return Inertia::render('Dashboard');
    })->name('dashboard');

    Route::resource('processos', ProcessController::class);
    Route::post('process-events', [\App\Http\Controllers\Process\ProcessEventController::class, 'store'])->name('process-events.store');
    Route::resource('pessoas', \App\Http\Controllers\People\PeopleController::class)->names('people');
    Route::get('api/people/search', \App\Http\Controllers\People\PeopleSearchController::class)->name('people.search');
    Route::get('/agenda', [\App\Http\Controllers\Calendar\CalendarController::class, 'index'])->name('calendar.index');
    Route::get('/documentos', [\App\Http\Controllers\Document\DocumentController::class, 'index'])->name('documents.index');
    Route::get('/modelos', [\App\Http\Controllers\Template\TemplateController::class, 'index'])->name('templates.index');
    Route::get('/financeiro', [\App\Http\Controllers\Financial\FinancialController::class, 'index'])->name('financial.index');
    Route::post('/financeiro', [\App\Http\Controllers\Financial\FinancialController::class, 'store'])->name('financial.store');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'up $date'])->name('profile.up $date');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
