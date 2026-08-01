<?php

use App\Enums\FinancialEntryType;
use App\Models\FinancialEntry;
use App\Models\FinancialInstallment;
use App\Models\User;
use App\Queries\MonthlyFinancialSummary;
use Carbon\CarbonImmutable;

function financialInstallment(User $user, FinancialEntryType $type, array $attributes = []): FinancialInstallment
{
    $entry = FinancialEntry::factory()->recycle($user->workspace)->standalone()->type($type)->create();

    return FinancialInstallment::factory()
        ->for($entry, 'entry')
        ->recycle($user->workspace)
        ->create($attributes);
}

test('recebido soma o que foi pago dentro do mês navegado', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    financialInstallment($user, FinancialEntryType::ContractualFee, [
        'due_date' => '2026-07-10', 'amount_cents' => 10000, 'paid_at' => '2026-07-15', 'paid_amount_cents' => 10000,
    ]);
    // Paid in a different month: must not count for July.
    financialInstallment($user, FinancialEntryType::ContractualFee, [
        'due_date' => '2026-06-10', 'amount_cents' => 5000, 'paid_at' => '2026-06-15', 'paid_amount_cents' => 5000,
    ]);
    // Still unpaid: must not count as received.
    financialInstallment($user, FinancialEntryType::ContractualFee, [
        'due_date' => '2026-07-20', 'amount_cents' => 2000,
    ]);

    $summary = (new MonthlyFinancialSummary)->forMonth(2026, 7);

    expect($summary['received_cents'])->toBe(10000);
});

test('a receber soma parcelas em aberto que vencem no mês navegado', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    financialInstallment($user, FinancialEntryType::MonthlyFee, ['due_date' => '2026-07-10', 'amount_cents' => 30000]);
    // Due in another month: must not count.
    financialInstallment($user, FinancialEntryType::MonthlyFee, ['due_date' => '2026-08-10', 'amount_cents' => 40000]);
    // Already paid: must not count as receivable.
    financialInstallment($user, FinancialEntryType::MonthlyFee, [
        'due_date' => '2026-07-15', 'amount_cents' => 9999, 'paid_at' => '2026-07-16', 'paid_amount_cents' => 9999,
    ]);

    $summary = (new MonthlyFinancialSummary)->forMonth(2026, 7);

    expect($summary['receivable_cents'])->toBe(30000);
});

test('em atraso soma tudo que está vencido, ignorando o mês navegado', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    // Overdue since March — still a problem when looking at July.
    financialInstallment($user, FinancialEntryType::ContractualFee, ['due_date' => '2026-03-05', 'amount_cents' => 15000]);
    // Overdue within July itself.
    financialInstallment($user, FinancialEntryType::ContractualFee, ['due_date' => '2026-07-01', 'amount_cents' => 5000]);
    // Due in the future: not overdue.
    financialInstallment($user, FinancialEntryType::ContractualFee, ['due_date' => '2026-12-01', 'amount_cents' => 999999]);
    // Overdue but paid: not overdue anymore.
    financialInstallment($user, FinancialEntryType::ContractualFee, [
        'due_date' => '2026-01-01', 'amount_cents' => 7777, 'paid_at' => '2026-06-01', 'paid_amount_cents' => 7777,
    ]);

    $this->travelTo(CarbonImmutable::parse('2026-07-25', 'America/Sao_Paulo'));

    $summary = (new MonthlyFinancialSummary)->forMonth(2026, 7);

    expect($summary['overdue_cents'])->toBe(20000);
});

test('despesas do mês soma lançamentos do tipo despesa, e nunca entra em recebido ou a receber', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    financialInstallment($user, FinancialEntryType::Expense, ['due_date' => '2026-07-05', 'amount_cents' => 12400]);
    // Expense in another month: must not count.
    financialInstallment($user, FinancialEntryType::Expense, ['due_date' => '2026-08-05', 'amount_cents' => 50000]);
    // A large income entry in the same month — must not leak into expenses.
    financialInstallment($user, FinancialEntryType::ContractualFee, ['due_date' => '2026-07-05', 'amount_cents' => 999999]);

    $summary = (new MonthlyFinancialSummary)->forMonth(2026, 7);

    expect($summary['expenses_cents'])->toBe(12400)
        ->and($summary['receivable_cents'])->toBe(999999);
});

test('isolamento de tenant: o resumo de um escritório nunca soma dinheiro do outro', function () {
    $mine = User::factory()->create();
    $theirs = User::factory()->create();

    $this->actingAs($theirs);
    financialInstallment($theirs, FinancialEntryType::ContractualFee, ['due_date' => '2026-07-10', 'amount_cents' => 500000]);

    $this->actingAs($mine);
    financialInstallment($mine, FinancialEntryType::ContractualFee, ['due_date' => '2026-07-10', 'amount_cents' => 1000]);

    $summary = (new MonthlyFinancialSummary)->forMonth(2026, 7);

    expect($summary['receivable_cents'])->toBe(1000);
});
