<?php

use App\Enums\PersonType;
use App\Models\AuditLog;
use App\Models\Person;
use App\Models\User;

const VALID_CPF = '52998224725';
const VALID_CNPJ = '11222333000181';

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('lists people of the workspace', function () {
    Person::factory()->for($this->user->workspace)->create(['name' => 'Construtora Delta S.A.']);

    $this->get(route('people.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('people/index')
            ->has('people.data', 1)
            ->where('people.data.0.name', 'Construtora Delta S.A.')
        );
});

test('creates an individual with a valid cpf', function () {
    $this->post(route('people.store'), [
        'type' => PersonType::Individual->value,
        'name' => 'Ricardo Fontes',
        'document' => '529.982.247-25',
        'email' => 'rfontes@icloud.com',
    ])->assertRedirect();

    $person = Person::firstOrFail();

    expect($person->name)->toBe('Ricardo Fontes')
        ->and($person->document)->toBe(VALID_CPF)         // stored as digits only
        ->and($person->documentFormatted())->toBe('529.982.247-25')
        ->and($person->workspace_id)->toBe($this->user->workspace_id)
        ->and($person->uuid)->not->toBeNull();
});

test('creates a company with a valid cnpj', function () {
    $this->post(route('people.store'), [
        'type' => PersonType::Company->value,
        'name' => 'Construtora Delta S.A.',
        'display_name' => 'Delta',
        'document' => '11.222.333/0001-81',
    ])->assertRedirect();

    expect(Person::firstOrFail())
        ->document->toBe(VALID_CNPJ)
        ->type->toBe(PersonType::Company)
        ->shortName()->toBe('Delta');
});

test('creates a person without a document', function () {
    $this->post(route('people.store'), [
        'type' => PersonType::Individual->value,
        'name' => 'Espólio de J. Andrade',
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect(Person::firstOrFail()->document)->toBeNull();
});

test('updates a person', function () {
    $person = Person::factory()->for($this->user->workspace)->create(['name' => 'Nome Antigo']);

    $this->put(route('people.update', $person), [
        'type' => $person->type->value,
        'name' => 'Nome Novo',
        'document' => $person->document,
    ])->assertRedirect();

    expect($person->refresh()->name)->toBe('Nome Novo');
});

test('updating a person keeping its own document does not trip the unique rule', function () {
    $person = Person::factory()->for($this->user->workspace)->create(['document' => VALID_CPF]);

    $this->put(route('people.update', $person), [
        'type' => PersonType::Individual->value,
        'name' => 'Mesmo Documento',
        'document' => VALID_CPF,
    ])->assertSessionHasNoErrors();
});

test('soft deletes a person so case history survives', function () {
    $person = Person::factory()->for($this->user->workspace)->create();

    $this->delete(route('people.destroy', $person))->assertRedirect();

    expect(Person::count())->toBe(0)
        ->and(Person::withTrashed()->count())->toBe(1);
});

test('writes an audit trail when a person changes', function () {
    $person = Person::factory()->for($this->user->workspace)->create(['name' => 'Antes']);

    $this->put(route('people.update', $person), [
        'type' => $person->type->value,
        'name' => 'Depois',
        'document' => $person->document,
    ]);

    $log = AuditLog::query()->where('action', 'person.updated')->firstOrFail();

    expect($log->old_values)->toBe(['name' => 'Antes'])
        ->and($log->new_values)->toBe(['name' => 'Depois'])
        ->and($log->user_id)->toBe($this->user->id);
});

test('finds people by name and by document digits', function (string $term) {
    Person::factory()->for($this->user->workspace)->create([
        'name' => 'Construtora Delta S.A.',
        'document' => VALID_CNPJ,
    ]);
    Person::factory()->for($this->user->workspace)->create(['name' => 'Outra Empresa']);

    $this->get(route('people.index', ['busca' => $term]))
        ->assertInertia(fn ($page) => $page
            ->has('people.data', 1)
            ->where('people.data.0.name', 'Construtora Delta S.A.')
        );
})->with([
    'por nome' => 'Delta',
    'por documento formatado' => '11.222.333',
    'por documento sem formatacao' => '11222333',
]);
