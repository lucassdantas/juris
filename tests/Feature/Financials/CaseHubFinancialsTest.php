<?php

use App\Enums\FinancialEntryType;
use App\Enums\UserRole;
use App\Models\Document;
use App\Models\FinancialEntry;
use App\Models\FinancialInstallment;
use App\Models\LegalCase;
use App\Models\User;

/**
 * Regression test for a bug this fatia's manual "run the app" verification
 * uncovered in the pré-existing (Fase 4) Documentos tab: a JsonResource
 * collection built over a plain Eloquent Collection has no "data" wrapper
 * once it crosses Inertia — only a paginator's does (see cases/show.tsx and
 * DuplicateTemplate's sibling fix in the mass-assignment commit). The
 * frontend was reading `documents.data`, which was always undefined.
 */
test('the documents prop on the Hub is a plain array, not wrapped in data', function () {
    $user = User::factory()->create();
    $case = LegalCase::factory()->recycle($user->workspace)->create();
    $document = Document::factory()->recycle($user->workspace)->create(['legal_case_id' => $case->id]);

    $this->actingAs($user)
        ->get(route('cases.show', $case))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('documents', 1)
            ->where('documents.0.uuid', $document->uuid));
});

test('the case hub carries only the lançamentos tied to that case', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $case = LegalCase::factory()->recycle($user->workspace)->create();
    $otherCase = LegalCase::factory()->recycle($user->workspace)->create();

    $entry = FinancialEntry::factory()->recycle($user->workspace)->create(['legal_case_id' => $case->id]);
    FinancialInstallment::factory()->for($entry, 'entry')->recycle($user->workspace)->amount(10000)->create();

    // Tied to a different case in the same workspace — must not appear here.
    FinancialEntry::factory()->recycle($user->workspace)->create(['legal_case_id' => $otherCase->id]);

    // Not tied to any case — must not appear here either.
    FinancialEntry::factory()->recycle($user->workspace)->standalone()->create();

    $this->get(route('cases.show', $case))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('cases/show')
            // A plain (non-paginated) collection through a Resource has no
            // "data" wrapper over Inertia — only a paginator's does.
            ->has('financialEntries', 1)
            ->where('financialEntries.0.uuid', $entry->uuid));
});

test('a lançamento created from the Hub is already tied to that case', function () {
    $user = User::factory()->create();
    $case = LegalCase::factory()->recycle($user->workspace)->create();

    $this->actingAs($user)
        ->post(route('financials.store'), [
            'type' => FinancialEntryType::MonthlyFee->value,
            'total_cents' => 30000,
            'installments_count' => 1,
            'first_due_date' => '2026-08-01',
            'legal_case_id' => $case->id,
        ])
        ->assertRedirect();

    $entry = FinancialEntry::query()->sole();

    expect($entry->legal_case_id)->toBe($case->id);
});

test('another workspace never sees a case-tied lançamento through the Hub', function () {
    $mine = User::factory()->create();
    $theirs = User::factory()->create();

    $foreignCase = LegalCase::factory()->recycle($theirs->workspace)->create();
    FinancialEntry::factory()->recycle($theirs->workspace)->create(['legal_case_id' => $foreignCase->id]);

    $this->actingAs($mine)
        ->get(route('cases.show', $foreignCase))
        ->assertNotFound();
});

test('an assistant sees the Financeiro tab but cannot manage lançamentos from it', function () {
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);
    $case = LegalCase::factory()->recycle($assistant->workspace)->create();

    $this->actingAs($assistant)
        ->get(route('cases.show', $case))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('can_manage_financials', false));
});
