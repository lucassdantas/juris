<?php

use App\Enums\FinancialEntryType;
use App\Enums\UserRole;
use App\Models\FinancialEntry;
use App\Models\FinancialInstallment;
use App\Models\LegalCase;
use App\Models\User;

test('cannot reach a lançamento from another workspace', function () {
    $mine = User::factory()->create();
    $theirs = User::factory()->create();

    $foreign = FinancialEntry::factory()->recycle($theirs->workspace)->standalone()->create();

    $this->actingAs($mine)
        ->put(route('financials.update', $foreign), [
            'type' => FinancialEntryType::Expense->value,
        ])
        ->assertNotFound();

    $this->actingAs($mine)
        ->delete(route('financials.destroy', $foreign))
        ->assertNotFound();

    expect(FinancialEntry::withoutGlobalScope('workspace')->count())->toBe(1);
});

test('an assistant can register and edit a lançamento', function () {
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);

    $entry = FinancialEntry::factory()->recycle($assistant->workspace)->standalone()->create();

    $this->actingAs($assistant)
        ->put(route('financials.update', $entry), [
            'type' => FinancialEntryType::CourtCost->value,
            'description' => 'Custas de recurso',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($entry->fresh())
        ->type->toBe(FinancialEntryType::CourtCost)
        ->description->toBe('Custas de recurso');
});

test('an assistant cannot delete a lançamento', function () {
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);

    $entry = FinancialEntry::factory()->recycle($assistant->workspace)->standalone()->create();

    $this->actingAs($assistant)
        ->delete(route('financials.destroy', $entry))
        ->assertForbidden();

    expect(FinancialEntry::count())->toBe(1);
});

test('a lawyer deleting a lançamento archives it and its installments, instead of erasing them', function () {
    $lawyer = User::factory()->create(['role' => UserRole::Lawyer]);

    $entry = FinancialEntry::factory()->recycle($lawyer->workspace)->standalone()->create();
    FinancialInstallment::factory()
        ->for($entry, 'entry')
        ->recycle($lawyer->workspace)
        ->dueOn('2026-09-01')
        ->amount(1000)
        ->create();

    $this->actingAs($lawyer)
        ->delete(route('financials.destroy', $entry))
        ->assertRedirect();

    expect(FinancialEntry::count())->toBe(0)
        ->and(FinancialEntry::withTrashed()->count())->toBe(1)
        ->and($entry->installments()->withTrashed()->count())->toBe(1)
        ->and($entry->installments()->count())->toBe(0);
});

test('cannot move a lançamento into a case of another workspace when editing', function () {
    $mine = User::factory()->create();
    $theirs = User::factory()->create();

    $entry = FinancialEntry::factory()->recycle($mine->workspace)->standalone()->create();
    $foreignCase = LegalCase::factory()->recycle($theirs->workspace)->create();

    $this->actingAs($mine)
        ->put(route('financials.update', $entry), [
            'type' => FinancialEntryType::Expense->value,
            'legal_case_id' => $foreignCase->id,
        ])
        ->assertSessionHasErrors('legal_case_id');

    expect($entry->fresh()->legal_case_id)->toBeNull();
});
