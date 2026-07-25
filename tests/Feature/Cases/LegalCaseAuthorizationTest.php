<?php

use App\Enums\CaseArea;
use App\Enums\CasePhase;
use App\Enums\CaseStatus;
use App\Enums\UserRole;
use App\Models\LegalCase;
use App\Models\Person;
use App\Models\User;

test('guests cannot reach the cases area', function () {
    $this->get(route('cases.index'))->assertRedirect(route('login'));
});

test('a case from another workspace is not found', function () {
    $mine = User::factory()->create();
    $theirs = User::factory()->create();

    $foreign = LegalCase::factory()->recycle($theirs->workspace)->create();

    $this->actingAs($mine)
        ->get(route('cases.index'))
        ->assertInertia(fn ($page) => $page->has('cases.data', 0));

    $this->actingAs($mine)->get(route('cases.show', $foreign))->assertNotFound();

    $this->actingAs($mine)
        ->put(route('cases.update', $foreign), [
            'title' => 'Tentando editar dado alheio',
            'status' => CaseStatus::Active->value,
            'phase' => CasePhase::Initial->value,
            'area' => CaseArea::Civil->value,
            'client_id' => $foreign->client_id,
        ])
        ->assertNotFound();

    $this->actingAs($mine)
        ->delete(route('cases.destroy', $foreign))
        ->assertNotFound();

    expect($foreign->refresh()->trashed())->toBeFalse();
});

test('an assistant may register and edit cases', function () {
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);
    $legalCase = LegalCase::factory()->recycle($assistant->workspace)->create();
    $client = Person::factory()->for($assistant->workspace)->create();

    $this->actingAs($assistant)
        ->post(route('cases.store'), [
            'title' => 'Caso do assistente',
            'status' => CaseStatus::Active->value,
            'phase' => CasePhase::Initial->value,
            'area' => CaseArea::Civil->value,
            'client_id' => $client->id,
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($assistant)
        ->put(route('cases.update', $legalCase), [
            'title' => 'Editado pelo assistente',
            'status' => $legalCase->status->value,
            'phase' => $legalCase->phase->value,
            'area' => $legalCase->area->value,
            'client_id' => $legalCase->client_id,
        ])
        ->assertSessionHasNoErrors();
});

test('an assistant may not archive a case', function () {
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);
    $legalCase = LegalCase::factory()->recycle($assistant->workspace)->create();

    $this->actingAs($assistant)
        ->delete(route('cases.destroy', $legalCase))
        ->assertForbidden();

    expect($legalCase->refresh()->trashed())->toBeFalse();
});

test('a lawyer may archive a case', function () {
    $lawyer = User::factory()->create(['role' => UserRole::Lawyer]);
    $legalCase = LegalCase::factory()->recycle($lawyer->workspace)->create();

    $this->actingAs($lawyer)
        ->delete(route('cases.destroy', $legalCase))
        ->assertRedirect();

    expect($legalCase->refresh()->trashed())->toBeTrue();
});
