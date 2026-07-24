<?php

use App\Enums\PersonType;
use App\Models\Person;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('rejects an invalid cpf and stores nothing', function (string $cpf) {
    $this->post(route('people.store'), [
        'type' => PersonType::Individual->value,
        'name' => 'Fulano',
        'document' => $cpf,
    ])->assertSessionHasErrors('document');

    expect(Person::count())->toBe(0);
})->with([
    'digitos repetidos' => '111.111.111-11',
    'digito verificador errado' => '529.982.247-26',
    'curto demais' => '5299822',
    'texto' => 'nao-e-um-cpf',
]);

test('rejects an invalid cnpj', function (string $cnpj) {
    $this->post(route('people.store'), [
        'type' => PersonType::Company->value,
        'name' => 'Empresa',
        'document' => $cnpj,
    ])->assertSessionHasErrors('document');
})->with([
    'digito verificador errado' => '11.222.333/0001-82',
    'digitos repetidos' => '11.111.111/1111-11',
]);

test('rejects a cpf informed for a company', function () {
    $this->post(route('people.store'), [
        'type' => PersonType::Company->value,
        'name' => 'Empresa com CPF',
        'document' => '529.982.247-25',
    ])->assertSessionHasErrors('document');
});

test('rejects a cnpj informed for an individual', function () {
    $this->post(route('people.store'), [
        'type' => PersonType::Individual->value,
        'name' => 'Pessoa com CNPJ',
        'document' => '11.222.333/0001-81',
    ])->assertSessionHasErrors('document');
});

test('requires name and type', function () {
    $this->post(route('people.store'), [])
        ->assertSessionHasErrors(['type', 'name']);
});

test('rejects an invalid person type', function () {
    $this->post(route('people.store'), [
        'type' => 'alienigena',
        'name' => 'Fulano',
    ])->assertSessionHasErrors('type');
});

test('rejects a duplicated document inside the same workspace', function () {
    Person::factory()->for($this->user->workspace)->create(['document' => '52998224725']);

    $this->post(route('people.store'), [
        'type' => PersonType::Individual->value,
        'name' => 'Documento Repetido',
        'document' => '529.982.247-25',
    ])->assertSessionHasErrors('document');

    expect(Person::count())->toBe(1);
});

test('allows the same document in different workspaces', function () {
    $other = User::factory()->create();
    Person::factory()->for($other->workspace)->create(['document' => '52998224725']);

    $this->post(route('people.store'), [
        'type' => PersonType::Individual->value,
        'name' => 'Mesmo CPF, outro escritorio',
        'document' => '529.982.247-25',
    ])->assertSessionHasNoErrors();
});

test('rejects an invalid email', function () {
    $this->post(route('people.store'), [
        'type' => PersonType::Individual->value,
        'name' => 'Fulano',
        'email' => 'nao-e-email',
    ])->assertSessionHasErrors('email');
});
