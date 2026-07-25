<?php

use App\Enums\CaseArea;
use App\Enums\CasePhase;
use App\Enums\CaseStatus;
use App\Models\AuditLog;
use App\Models\CaseParty;
use App\Models\LegalCase;
use App\Models\Person;
use App\Models\TeamMember;
use App\Models\User;

const VALID_CNJ = '0001327-10.2019.8.26.0100';
const VALID_CNJ_DIGITS = '00013271020198260100';

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->client = Person::factory()->for($this->user->workspace)->create();
    $this->responsible = TeamMember::factory()->for($this->user->workspace)->create();
});

function baseCasePayload(array $overrides = []): array
{
    return array_merge([
        'title' => 'Cobrança de aluguéis atrasados',
        'cnj_number' => VALID_CNJ,
        'status' => CaseStatus::Active->value,
        'phase' => CasePhase::Initial->value,
        'area' => CaseArea::Civil->value,
    ], $overrides);
}

test('lists the cases of the workspace', function () {
    LegalCase::factory()->recycle($this->user->workspace)->create(['title' => 'Caso Delta']);

    $this->get(route('cases.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('cases/index')
            ->has('cases.data', 1)
            ->where('cases.data.0.title', 'Caso Delta')
        );
});

test('creates a case with a valid cnj number and auto-creates the client as a party', function () {
    $this->post(route('cases.store'), baseCasePayload([
        'client_id' => $this->client->id,
        'responsible_id' => $this->responsible->id,
    ]))->assertRedirect();

    $legalCase = LegalCase::firstOrFail();

    expect($legalCase->title)->toBe('Cobrança de aluguéis atrasados')
        ->and($legalCase->cnj_number)->toBe(VALID_CNJ_DIGITS)
        ->and($legalCase->cnjFormatted())->toBe(VALID_CNJ)
        ->and($legalCase->workspace_id)->toBe($this->user->workspace_id)
        ->and($legalCase->uuid)->not->toBeNull();

    $party = CaseParty::firstOrFail();

    expect($party->person_id)->toBe($this->client->id)
        ->and($party->is_client)->toBeTrue();
});

test('creates a pré-processual case without a cnj number', function () {
    $this->post(route('cases.store'), baseCasePayload([
        'cnj_number' => null,
        'phase' => CasePhase::PreLitigation->value,
        'client_id' => $this->client->id,
    ]))->assertRedirect()->assertSessionHasNoErrors();

    expect(LegalCase::firstOrFail())
        ->cnj_number->toBeNull()
        ->phase->toBe(CasePhase::PreLitigation);
});

test('defaults the responsible to the acting user when omitted', function () {
    $ownerTeamMember = TeamMember::factory()->for($this->user->workspace)->create(['user_id' => $this->user->id]);

    $this->post(route('cases.store'), baseCasePayload([
        'client_id' => $this->client->id,
    ]))->assertRedirect();

    expect(LegalCase::firstOrFail()->responsible_id)->toBe($ownerTeamMember->id);
});

test('shows the hub of a case with parties and movements', function () {
    $legalCase = LegalCase::factory()->recycle($this->user->workspace)->create(['title' => 'Caso Delta']);

    $this->get(route('cases.show', $legalCase))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('cases/show')
            ->where('legalCase.title', 'Caso Delta')
        );
});

test('updates a case', function () {
    $legalCase = LegalCase::factory()->recycle($this->user->workspace)->create(['title' => 'Nome Antigo']);

    $this->put(route('cases.update', $legalCase), baseCasePayload([
        'title' => 'Nome Novo',
        'cnj_number' => $legalCase->cnj_number,
        'client_id' => $legalCase->client_id,
        'responsible_id' => $legalCase->responsible_id,
    ]))->assertRedirect();

    expect($legalCase->refresh()->title)->toBe('Nome Novo');
});

test('archives a case as a soft delete', function () {
    $legalCase = LegalCase::factory()->recycle($this->user->workspace)->create();

    $this->delete(route('cases.destroy', $legalCase))->assertRedirect(route('cases.index'));

    expect(LegalCase::count())->toBe(0)
        ->and(LegalCase::withTrashed()->first())
        ->status->toBe(CaseStatus::Archived);
});

test('writes an audit trail when a case changes', function () {
    $legalCase = LegalCase::factory()->recycle($this->user->workspace)->create(['title' => 'Antes']);

    $this->put(route('cases.update', $legalCase), baseCasePayload([
        'title' => 'Depois',
        'cnj_number' => $legalCase->cnj_number,
        'client_id' => $legalCase->client_id,
        'responsible_id' => $legalCase->responsible_id,
    ]));

    $log = AuditLog::query()->where('action', 'legal_case.updated')->firstOrFail();

    expect($log->old_values)->toBe(['title' => 'Antes'])
        ->and($log->new_values)->toBe(['title' => 'Depois'])
        ->and($log->user_id)->toBe($this->user->id);
});

test('finds cases by title and by cnj digits', function (string $term) {
    LegalCase::factory()->recycle($this->user->workspace)->create([
        'title' => 'Caso Delta',
        'cnj_number' => VALID_CNJ_DIGITS,
    ]);
    LegalCase::factory()->recycle($this->user->workspace)->create(['title' => 'Outro Caso']);

    $this->get(route('cases.index', ['busca' => $term]))
        ->assertInertia(fn ($page) => $page
            ->has('cases.data', 1)
            ->where('cases.data.0.title', 'Caso Delta')
        );
})->with([
    'por titulo' => 'Delta',
    'por cnj formatado' => '0001327-10',
    'por cnj sem formatacao' => '00013271020',
]);

test('filters cases by status and area', function () {
    LegalCase::factory()->recycle($this->user->workspace)->create(['status' => CaseStatus::Active, 'area' => CaseArea::Civil]);
    LegalCase::factory()->recycle($this->user->workspace)->create(['status' => CaseStatus::Suspended, 'area' => CaseArea::Labor]);

    $this->get(route('cases.index', ['area' => CaseArea::Labor->value]))
        ->assertInertia(fn ($page) => $page->has('cases.data', 1)->where('cases.data.0.area', 'labor'));
});
