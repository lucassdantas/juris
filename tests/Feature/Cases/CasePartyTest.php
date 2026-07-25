<?php

use App\Enums\CasePartyRole;
use App\Models\CaseParty;
use App\Models\LegalCase;
use App\Models\Person;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->legalCase = LegalCase::factory()->recycle($this->user->workspace)->create();
});

test('attaches a person to a case with a role', function () {
    $person = Person::factory()->for($this->user->workspace)->create();

    $this->post(route('cases.parties.store', $this->legalCase), [
        'person_id' => $person->id,
        'role' => CasePartyRole::Defendant->value,
    ])->assertRedirect();

    $party = CaseParty::query()->where('legal_case_id', $this->legalCase->id)->firstOrFail();

    expect($party->person_id)->toBe($person->id)
        ->and($party->role)->toBe(CasePartyRole::Defendant);
});

test('rejects the same person with the same role twice', function () {
    $person = Person::factory()->for($this->user->workspace)->create();

    CaseParty::factory()->create([
        'workspace_id' => $this->user->workspace_id,
        'legal_case_id' => $this->legalCase->id,
        'person_id' => $person->id,
        'role' => CasePartyRole::Witness,
    ]);

    $this->post(route('cases.parties.store', $this->legalCase), [
        'person_id' => $person->id,
        'role' => CasePartyRole::Witness->value,
    ])->assertSessionHasErrors();

    expect(CaseParty::count())->toBe(1);
});

test('rejects a person from another workspace', function () {
    $other = User::factory()->create();
    $foreignPerson = Person::factory()->for($other->workspace)->create();

    $this->post(route('cases.parties.store', $this->legalCase), [
        'person_id' => $foreignPerson->id,
        'role' => CasePartyRole::Witness->value,
    ])->assertSessionHasErrors('person_id');
});

test('detaches a party from a case', function () {
    $party = CaseParty::factory()->create([
        'workspace_id' => $this->user->workspace_id,
        'legal_case_id' => $this->legalCase->id,
    ]);

    $this->delete(route('cases.parties.destroy', [$this->legalCase, $party]))->assertRedirect();

    expect(CaseParty::count())->toBe(0);
});

test('cannot reach parties of a case from another workspace', function () {
    $mine = User::factory()->create();
    $theirs = User::factory()->create();

    $foreignCase = LegalCase::factory()->recycle($theirs->workspace)->create();
    $foreignPerson = Person::factory()->for($theirs->workspace)->create();

    $this->actingAs($mine)
        ->post(route('cases.parties.store', $foreignCase), [
            'person_id' => $foreignPerson->id,
            'role' => CasePartyRole::Witness->value,
        ])
        ->assertNotFound();
});
