<?php

use App\Enums\FinancialEntryType;
use App\Enums\UserRole;
use App\Models\FinancialEntry;
use App\Models\FinancialInstallment;
use App\Models\LegalCase;
use App\Models\User;
use Carbon\CarbonImmutable;

test('exports the entries and installments shown for the navigated month as CSV', function () {
    // Ancorado antes do vencimento da parcela de agosto — sem isto, o teste
    // fica refém do relógio real: a parcela de 10/08 vira "Atrasado" sozinha
    // assim que o calendário de verdade passa dessa data (ver
    // PaymentStatusCalculator), mesmo padrão de travelTo já usado em
    // MonthlyFinancialSummaryTest e PaymentTest.
    $this->travelTo(CarbonImmutable::parse('2026-07-25', 'America/Sao_Paulo'));

    $user = User::factory()->create(['role' => UserRole::Lawyer]);
    $case = LegalCase::factory()->recycle($user->workspace)->create(['title' => 'Caso Delta', 'cnj_number' => null]);

    $entry = FinancialEntry::factory()
        ->recycle($user->workspace)
        ->type(FinancialEntryType::ContractualFee)
        ->create(['legal_case_id' => $case->id]);

    FinancialInstallment::factory()->for($entry, 'entry')->recycle($user->workspace)
        ->number(1)->dueOn('2026-07-10')->amount(150000)->create(['paid_at' => '2026-07-11', 'paid_amount_cents' => 150000]);
    FinancialInstallment::factory()->for($entry, 'entry')->recycle($user->workspace)
        ->number(2)->dueOn('2026-08-10')->amount(150000)->create();

    $response = $this->actingAs($user)->get(route('financials.export', ['ano' => 2026, 'mes' => 7]));

    $response->assertOk();
    $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

    $csv = $response->streamedContent();

    expect($csv)->toStartWith("\u{FEFF}")
        ->and($csv)->toContain("Processo;Cliente;Tipo;Parcela;Vencimento;Valor;Pago em;Situação\r\n")
        ->and($csv)->toContain('Caso Delta')
        ->and($csv)->toContain('Honorário contratual')
        ->and($csv)->toContain('1/2;10/07/2026;1.500,00;11/07/2026;Pago')
        // The entry matched the July filter, so BOTH its installments are
        // exported, same as the screen shows the whole lançamento.
        ->and($csv)->toContain('2/2;10/08/2026;1.500,00;;Em aberto');
});

test('respects the type filter', function () {
    $user = User::factory()->create(['role' => UserRole::Lawyer]);

    $fee = FinancialEntry::factory()->recycle($user->workspace)->standalone()->type(FinancialEntryType::ContractualFee)->create();
    FinancialInstallment::factory()->for($fee, 'entry')->recycle($user->workspace)->dueOn('2026-07-05')->create();

    $expense = FinancialEntry::factory()->recycle($user->workspace)->standalone()->type(FinancialEntryType::Expense)->create();
    FinancialInstallment::factory()->for($expense, 'entry')->recycle($user->workspace)->dueOn('2026-07-05')->create();

    $csv = $this->actingAs($user)
        ->get(route('financials.export', ['ano' => 2026, 'mes' => 7, 'tipo' => 'expense']))
        ->streamedContent();

    expect($csv)->toContain('Despesa')
        ->and($csv)->not->toContain('Honorário contratual');
});

test('a malicious description cannot execute as a formula when the CSV opens in Excel', function () {
    $user = User::factory()->create(['role' => UserRole::Lawyer]);
    $case = LegalCase::factory()->recycle($user->workspace)->create(['title' => "=cmd|'/c calc'!A1", 'cnj_number' => null]);
    $entry = FinancialEntry::factory()->recycle($user->workspace)->create(['legal_case_id' => $case->id]);
    FinancialInstallment::factory()->for($entry, 'entry')->recycle($user->workspace)->dueOn('2026-07-05')->create();

    $csv = $this->actingAs($user)
        ->get(route('financials.export', ['ano' => 2026, 'mes' => 7]))
        ->streamedContent();

    expect($csv)->toContain("'=cmd|'/c calc'!A1")
        ->and($csv)->not->toContain(";=cmd|'/c calc'!A1");
});

test('never exports a lançamento from another workspace', function () {
    $mine = User::factory()->create(['role' => UserRole::Lawyer]);
    $theirs = User::factory()->create(['role' => UserRole::Lawyer]);

    $foreignCase = LegalCase::factory()->recycle($theirs->workspace)->create(['title' => 'Processo Sigiloso Alheio']);
    $foreignEntry = FinancialEntry::factory()->recycle($theirs->workspace)->create(['legal_case_id' => $foreignCase->id]);
    FinancialInstallment::factory()->for($foreignEntry, 'entry')->recycle($theirs->workspace)->dueOn('2026-07-05')->create();

    $csv = $this->actingAs($mine)
        ->get(route('financials.export', ['ano' => 2026, 'mes' => 7]))
        ->streamedContent();

    expect($csv)->not->toContain('Processo Sigiloso Alheio');
});

test('an assistant cannot export the financeiro', function () {
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);

    $this->actingAs($assistant)
        ->get(route('financials.export'))
        ->assertForbidden();
});

test('exporting requires authentication', function () {
    $this->get(route('financials.export'))->assertRedirect(route('login'));
});
