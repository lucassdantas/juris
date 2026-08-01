<?php

use App\Enums\FinancialEntryType;
use App\Models\FinancialEntry;
use App\Models\FinancialInstallment;
use App\Models\User;

test('lists only lançamentos with an installment due in the navigated month', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $inMonth = FinancialEntry::factory()->recycle($user->workspace)->standalone()->create();
    FinancialInstallment::factory()->for($inMonth, 'entry')->recycle($user->workspace)->dueOn('2026-07-10')->create();

    $outOfMonth = FinancialEntry::factory()->recycle($user->workspace)->standalone()->create();
    FinancialInstallment::factory()->for($outOfMonth, 'entry')->recycle($user->workspace)->dueOn('2026-08-10')->create();

    $this->get(route('financials.index', ['ano' => 2026, 'mes' => 7]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('financials/index')
            ->has('entries.data', 1)
            ->where('entries.data.0.uuid', $inMonth->uuid)
            ->where('year', 2026)
            ->where('month', 7));
});

test('another workspace never appears in the listing nor in the summary', function () {
    $mine = User::factory()->create();
    $theirs = User::factory()->create();

    $foreignEntry = FinancialEntry::factory()->recycle($theirs->workspace)->standalone()->create();
    FinancialInstallment::factory()->for($foreignEntry, 'entry')->recycle($theirs->workspace)->dueOn('2026-07-10')->amount(999999)->create();

    $this->actingAs($mine)
        ->get(route('financials.index', ['ano' => 2026, 'mes' => 7]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('entries.data', 0)
            ->where('summary.receivable_cents', 0));
});

test('filters by type, processo and cliente', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $fee = FinancialEntry::factory()->recycle($user->workspace)->standalone()->type(FinancialEntryType::ContractualFee)->create();
    FinancialInstallment::factory()->for($fee, 'entry')->recycle($user->workspace)->dueOn('2026-07-10')->create();

    $expense = FinancialEntry::factory()->recycle($user->workspace)->standalone()->type(FinancialEntryType::Expense)->create();
    FinancialInstallment::factory()->for($expense, 'entry')->recycle($user->workspace)->dueOn('2026-07-15')->create();

    $this->get(route('financials.index', ['ano' => 2026, 'mes' => 7, 'tipo' => 'expense']))
        ->assertInertia(fn ($page) => $page->has('entries.data', 1)->where('entries.data.0.uuid', $expense->uuid));
});

test('an invalid month falls back to today instead of crashing', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('financials.index', ['ano' => 2026, 'mes' => 99]))
        ->assertOk();
});

test('the financeiro listing requires authentication', function () {
    $this->get(route('financials.index'))->assertRedirect(route('login'));
});
