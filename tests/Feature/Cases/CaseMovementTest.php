<?php

use App\Models\CaseMovement;
use App\Models\LegalCase;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->legalCase = LegalCase::factory()->recycle($this->user->workspace)->create();
});

test('adds a manual movement to the timeline', function () {
    $this->post(route('cases.movements.store', $this->legalCase), [
        'occurred_on' => '2026-07-20',
        'title' => 'Audiência de conciliação',
        'description' => 'Sem acordo entre as partes.',
    ])->assertRedirect();

    $movement = CaseMovement::query()->where('legal_case_id', $this->legalCase->id)->firstOrFail();

    expect($movement->title)->toBe('Audiência de conciliação')
        ->and($movement->occurred_on->toDateString())->toBe('2026-07-20')
        ->and($movement->created_by)->toBe($this->user->id);
});

test('rejects a movement dated in the future', function () {
    $this->post(route('cases.movements.store', $this->legalCase), [
        'occurred_on' => now()->addDay()->toDateString(),
        'title' => 'Andamento futuro',
    ])->assertSessionHasErrors('occurred_on');

    expect(CaseMovement::count())->toBe(0);
});

test('requires a title', function () {
    $this->post(route('cases.movements.store', $this->legalCase), [
        'occurred_on' => '2026-07-20',
    ])->assertSessionHasErrors('title');
});

test('deletes a movement', function () {
    $movement = CaseMovement::factory()->create([
        'workspace_id' => $this->user->workspace_id,
        'legal_case_id' => $this->legalCase->id,
    ]);

    $this->delete(route('cases.movements.destroy', [$this->legalCase, $movement]))->assertRedirect();

    expect(CaseMovement::count())->toBe(0);
});

test('cannot reach movements of a case from another workspace', function () {
    $mine = User::factory()->create();
    $theirs = User::factory()->create();

    $foreignCase = LegalCase::factory()->recycle($theirs->workspace)->create();

    $this->actingAs($mine)
        ->post(route('cases.movements.store', $foreignCase), [
            'occurred_on' => '2026-07-20',
            'title' => 'Tentando escrever em caso alheio',
        ])
        ->assertNotFound();
});
