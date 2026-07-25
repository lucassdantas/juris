<?php

use App\Enums\CaseArea;
use App\Enums\CasePhase;
use App\Enums\CaseStatus;
use App\Models\LegalCase;
use App\Models\Person;
use App\Models\TeamMember;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->client = Person::factory()->for($this->user->workspace)->create();
});

test('rejects an invalid cnj number and stores nothing', function (string $cnj) {
    $this->post(route('cases.store'), [
        'title' => 'Caso qualquer',
        'cnj_number' => $cnj,
        'status' => CaseStatus::Active->value,
        'phase' => CasePhase::Initial->value,
        'area' => CaseArea::Civil->value,
        'client_id' => $this->client->id,
    ])->assertSessionHasErrors('cnj_number');

    expect(LegalCase::count())->toBe(0);
})->with([
    'digito verificador errado' => '0001327-11.2019.8.26.0100',
    'curto demais' => '0001327-10.2019.8.26',
    'texto' => 'nao-e-um-cnj',
]);

test('rejects a duplicated cnj number inside the same workspace', function () {
    LegalCase::factory()->recycle($this->user->workspace)->create(['cnj_number' => '00013271020198260100']);

    $this->post(route('cases.store'), [
        'title' => 'Outro caso, mesmo cnj',
        'cnj_number' => '0001327-10.2019.8.26.0100',
        'status' => CaseStatus::Active->value,
        'phase' => CasePhase::Initial->value,
        'area' => CaseArea::Civil->value,
        'client_id' => $this->client->id,
    ])->assertSessionHasErrors('cnj_number');

    expect(LegalCase::count())->toBe(1);
});

test('allows the same cnj number in different workspaces', function () {
    $other = User::factory()->create();
    LegalCase::factory()->recycle($other->workspace)->create(['cnj_number' => '00013271020198260100']);

    $this->post(route('cases.store'), [
        'title' => 'Mesmo cnj, outro escritorio',
        'cnj_number' => '0001327-10.2019.8.26.0100',
        'status' => CaseStatus::Active->value,
        'phase' => CasePhase::Initial->value,
        'area' => CaseArea::Civil->value,
        'client_id' => $this->client->id,
    ])->assertSessionHasNoErrors();
});

test('requires title, phase, area and client', function () {
    $this->post(route('cases.store'), [])
        ->assertSessionHasErrors(['title', 'phase', 'area', 'client_id']);
});

test('rejects an invalid status, phase or area', function () {
    $this->post(route('cases.store'), [
        'title' => 'Caso qualquer',
        'status' => 'inventado',
        'phase' => 'inventado',
        'area' => 'inventado',
        'client_id' => $this->client->id,
    ])->assertSessionHasErrors(['status', 'phase', 'area']);
});

test('rejects a client from another workspace', function () {
    $other = User::factory()->create();
    $foreignClient = Person::factory()->for($other->workspace)->create();

    $this->post(route('cases.store'), [
        'title' => 'Caso qualquer',
        'status' => CaseStatus::Active->value,
        'phase' => CasePhase::Initial->value,
        'area' => CaseArea::Civil->value,
        'client_id' => $foreignClient->id,
    ])->assertSessionHasErrors('client_id');
});

test('rejects a responsible from another workspace', function () {
    $other = User::factory()->create();
    $foreignTeamMember = TeamMember::factory()->for($other->workspace)->create();

    $this->post(route('cases.store'), [
        'title' => 'Caso qualquer',
        'status' => CaseStatus::Active->value,
        'phase' => CasePhase::Initial->value,
        'area' => CaseArea::Civil->value,
        'client_id' => $this->client->id,
        'responsible_id' => $foreignTeamMember->id,
    ])->assertSessionHasErrors('responsible_id');
});

test('rejects a negative claim amount', function () {
    $this->post(route('cases.store'), [
        'title' => 'Caso qualquer',
        'status' => CaseStatus::Active->value,
        'phase' => CasePhase::Initial->value,
        'area' => CaseArea::Civil->value,
        'client_id' => $this->client->id,
        'claim_amount_cents' => -100,
    ])->assertSessionHasErrors('claim_amount_cents');
});
