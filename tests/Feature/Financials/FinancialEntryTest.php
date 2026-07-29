<?php

use App\Enums\FinancialEntryType;
use App\Models\AuditLog;
use App\Models\FinancialEntry;
use App\Models\FinancialInstallment;
use App\Models\LegalCase;
use App\Models\Person;
use App\Models\User;

test('registers a lançamento parcelado, and the installments sum exactly to the total', function () {
    $user = User::factory()->create();
    $case = LegalCase::factory()->recycle($user->workspace)->create();

    $this->actingAs($user)
        ->post(route('financials.store'), [
            'type' => FinancialEntryType::ContractualFee->value,
            'description' => 'Honorários — revisão de contrato',
            'total_cents' => 100, // R$1,00 in 3x: the classic can't-lose-a-centavo case
            'installments_count' => 3,
            'first_due_date' => '2026-08-10',
            'legal_case_id' => $case->id,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $entry = FinancialEntry::query()->sole();

    expect($entry->type)->toBe(FinancialEntryType::ContractualFee)
        ->and($entry->total_cents)->toBe(100)
        ->and($entry->legal_case_id)->toBe($case->id)
        ->and($entry->workspace_id)->toBe($user->workspace_id)
        ->and($entry->created_by)->toBe($user->id);

    $installments = FinancialInstallment::query()->orderBy('number')->get();

    expect($installments)->toHaveCount(3)
        ->and($installments->sum('amount_cents'))->toBe(100)
        ->and($installments->pluck('amount_cents')->all())->toBe([34, 33, 33])
        ->and($installments->pluck('number')->all())->toBe([1, 2, 3])
        ->and($installments->first()->due_date->toDateString())->toBe('2026-08-10')
        ->and($installments->get(1)->due_date->toDateString())->toBe('2026-09-10')
        ->and($installments->get(2)->due_date->toDateString())->toBe('2026-10-10');

    expect($installments->every(fn (FinancialInstallment $i) => $i->workspace_id === $user->workspace_id))->toBeTrue();
});

test('an à-vista lançamento is one installment of one', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('financials.store'), [
        'type' => FinancialEntryType::Expense->value,
        'total_cents' => 50000,
        'installments_count' => 1,
        'first_due_date' => '2026-08-01',
    ]);

    expect(FinancialInstallment::query()->sole())
        ->number->toBe(1)
        ->amount_cents->toBe(50000);
});

test('rejects a zero or negative total', function (int $totalCents) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('financials.store'), [
            'type' => FinancialEntryType::Expense->value,
            'total_cents' => $totalCents,
            'installments_count' => 1,
            'first_due_date' => '2026-08-01',
        ])
        ->assertSessionHasErrors('total_cents');

    expect(FinancialEntry::count())->toBe(0);
})->with([0, -100]);

test('rejects zero installments', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('financials.store'), [
            'type' => FinancialEntryType::Expense->value,
            'total_cents' => 1000,
            'installments_count' => 0,
            'first_due_date' => '2026-08-01',
        ])
        ->assertSessionHasErrors('installments_count');

    expect(FinancialEntry::count())->toBe(0);
});

test('rejects an unreasonably high installment count', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('financials.store'), [
            'type' => FinancialEntryType::Expense->value,
            'total_cents' => 1000,
            'installments_count' => 200,
            'first_due_date' => '2026-08-01',
        ])
        ->assertSessionHasErrors('installments_count');

    expect(FinancialEntry::count())->toBe(0);
});

test('rejects an invalid type', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('financials.store'), [
            'type' => 'not_a_real_type',
            'total_cents' => 1000,
            'installments_count' => 1,
            'first_due_date' => '2026-08-01',
        ])
        ->assertSessionHasErrors('type');

    expect(FinancialEntry::count())->toBe(0);
});

test('refuses to attach a lançamento to a case of another workspace', function () {
    $mine = User::factory()->create();
    $theirs = User::factory()->create();

    $foreignCase = LegalCase::factory()->recycle($theirs->workspace)->create();

    $this->actingAs($mine)
        ->post(route('financials.store'), [
            'type' => FinancialEntryType::ContractualFee->value,
            'total_cents' => 1000,
            'installments_count' => 1,
            'first_due_date' => '2026-08-01',
            'legal_case_id' => $foreignCase->id,
        ])
        ->assertSessionHasErrors('legal_case_id');

    expect(FinancialEntry::count())->toBe(0);
});

test('refuses to bill a client (person) from another workspace', function () {
    $mine = User::factory()->create();
    $theirs = User::factory()->create();

    $foreignPerson = Person::factory()->recycle($theirs->workspace)->create();

    $this->actingAs($mine)
        ->post(route('financials.store'), [
            'type' => FinancialEntryType::ContractualFee->value,
            'total_cents' => 1000,
            'installments_count' => 1,
            'first_due_date' => '2026-08-01',
            'person_id' => $foreignPerson->id,
        ])
        ->assertSessionHasErrors('person_id');

    expect(FinancialEntry::count())->toBe(0);
});

test('creating a lançamento is audited', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('financials.store'), [
        'type' => FinancialEntryType::Expense->value,
        'total_cents' => 1000,
        'installments_count' => 1,
        'first_due_date' => '2026-08-01',
    ]);

    expect(AuditLog::query()->where('action', 'financial_entry.created')->exists())->toBeTrue()
        ->and(AuditLog::query()->where('action', 'financial_installment.created')->exists())->toBeTrue();
});

test('the financeiro routes require authentication', function () {
    $entry = FinancialEntry::factory()->create();

    $this->post(route('financials.store'), [])->assertRedirect(route('login'));
    $this->put(route('financials.update', $entry), [])->assertRedirect(route('login'));
    $this->delete(route('financials.destroy', $entry))->assertRedirect(route('login'));
});
