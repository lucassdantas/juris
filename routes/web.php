<?php

use App\Http\Controllers\AgendaController;
use App\Http\Controllers\Billing\AsaasWebhookController;
use App\Http\Controllers\Billing\BillingController;
use App\Http\Controllers\CalendarEvents\CalendarEventController;
use App\Http\Controllers\CaseMovements\CaseMovementController;
use App\Http\Controllers\CaseParties\CasePartyController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Deadlines\CalculateDeadlineController;
use App\Http\Controllers\Documents\DocumentController;
use App\Http\Controllers\Documents\DocumentDownloadController;
use App\Http\Controllers\Documents\DocumentVersionController;
use App\Http\Controllers\Documents\UseTemplateController;
use App\Http\Controllers\Financials\FinancialEntryController;
use App\Http\Controllers\Financials\FinancialInstallmentController;
use App\Http\Controllers\LegalCases\LegalCaseController;
use App\Http\Controllers\Notifications\NotificationController;
use App\Http\Controllers\People\CompanyLookupController;
use App\Http\Controllers\People\PersonController;
use App\Http\Controllers\Team\TeamMemberAccessController;
use App\Http\Controllers\Team\TeamMemberController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('welcome');
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    // Meu Dia — o cockpit de prazos e agenda do dia.
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Agenda semanal e eventos (prazos, audiências, reuniões, lembretes).
    Route::get('agenda', [AgendaController::class, 'index'])->name('agenda.index');
    Route::post('agenda/eventos', [CalendarEventController::class, 'store'])->name('events.store');
    Route::put('agenda/eventos/{calendarEvent}', [CalendarEventController::class, 'update'])->name('events.update');
    Route::delete('agenda/eventos/{calendarEvent}', [CalendarEventController::class, 'destroy'])->name('events.destroy');
    Route::post('agenda/eventos/{calendarEvent}/concluir', [CalendarEventController::class, 'complete'])->name('events.complete');
    Route::post('agenda/eventos/{calendarEvent}/reabrir', [CalendarEventController::class, 'reopen'])->name('events.reopen');

    // Contagem de prazo em dias úteis (CPC art. 219) — só calcula, nada grava.
    Route::post('agenda/prazos/calcular', CalculateDeadlineController::class)
        ->middleware('throttle:60,1')
        ->name('deadlines.calculate');

    // Sino de notificações.
    Route::post('notificacoes/{notification}/lida', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('notificacoes/ler-todas', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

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

    // Documentos — arquivos ficam fora do webroot; a única porta é o download
    // autenticado abaixo, que passa por Policy.
    Route::get('documentos', [DocumentController::class, 'index'])->name('documents.index');
    Route::post('documentos', [DocumentController::class, 'store'])->name('documents.store');
    Route::put('documentos/{document}', [DocumentController::class, 'update'])->name('documents.update');
    Route::delete('documentos/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');

    Route::get('documentos/{document}/download', [DocumentDownloadController::class, 'current'])->name('documents.download');
    Route::get('documentos/{document}/versoes/{version}/download', [DocumentDownloadController::class, 'version'])
        ->scopeBindings()
        ->name('documents.versions.download');

    // Enviar de novo cria v2 e preserva a v1 — nunca sobrescreve.
    Route::post('documentos/{document}/versoes', [DocumentVersionController::class, 'store'])->name('documents.versions.store');
    Route::post('documentos/{document}/usar-modelo', UseTemplateController::class)->name('documents.use-template');

    // Financeiro — lançamentos (honorários, custas, despesas) e suas parcelas.
    Route::get('financeiro', [FinancialEntryController::class, 'index'])->name('financials.index');
    Route::get('financeiro/exportar', [FinancialEntryController::class, 'export'])->name('financials.export');
    Route::post('financeiro', [FinancialEntryController::class, 'store'])->name('financials.store');
    Route::put('financeiro/{financial_entry}', [FinancialEntryController::class, 'update'])->name('financials.update');
    Route::delete('financeiro/{financial_entry}', [FinancialEntryController::class, 'destroy'])->name('financials.destroy');

    Route::post('financeiro/parcelas/{financial_installment}/baixa', [FinancialInstallmentController::class, 'registerPayment'])
        ->name('financials.installments.pay');
    Route::post('financeiro/parcelas/{financial_installment}/estornar', [FinancialInstallmentController::class, 'undoPayment'])
        ->name('financials.installments.undo');

    // Equipe — cadastro do time, convite por e-mail, papel e ciclo de acesso.
    Route::get('equipe', [TeamMemberController::class, 'index'])->name('team.index');
    Route::post('equipe', [TeamMemberController::class, 'store'])->name('team.store');
    Route::put('equipe/{team_member}', [TeamMemberController::class, 'update'])->name('team.update');
    Route::delete('equipe/{team_member}', [TeamMemberController::class, 'destroy'])->name('team.destroy');

    Route::post('equipe/convidar', [TeamMemberAccessController::class, 'invite'])->name('team.invite');
    Route::post('equipe/{team_member}/reenviar-convite', [TeamMemberAccessController::class, 'resendInvite'])->name('team.resend-invite');
    Route::put('equipe/{team_member}/papel', [TeamMemberAccessController::class, 'changeRole'])->name('team.change-role');
    Route::post('equipe/{team_member}/desativar', [TeamMemberAccessController::class, 'deactivate'])->name('team.deactivate');
    Route::post('equipe/{team_member}/reativar', [TeamMemberAccessController::class, 'reactivate'])->name('team.reactivate');

    // Plano e cobrança — assinatura por assento via Asaas (Fase 7).
    Route::get('cobranca', [BillingController::class, 'show'])->name('billing.show');
    Route::post('cobranca/assinar', [BillingController::class, 'subscribe'])->name('billing.subscribe');
    Route::put('cobranca/plano', [BillingController::class, 'changePlan'])->name('billing.change-plan');
    Route::post('cobranca/cancelar', [BillingController::class, 'cancel'])->name('billing.cancel');
});

// Webhook do Asaas — fora de auth/verified (quem chama é o gateway, não um
// usuário logado) e isento de CSRF (ver bootstrap/app.php). Autenticado por
// header (asaas-access-token), não por sessão.
Route::post('webhooks/asaas', [AsaasWebhookController::class, 'handle'])->name('webhooks.asaas');

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
