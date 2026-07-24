<?php

use App\Enums\PersonType;
use App\Enums\UserRole;
use App\Models\Person;
use App\Models\User;

test('guests cannot reach the people area', function () {
    $this->get(route('people.index'))->assertRedirect(route('login'));
});

test('a person from another workspace is not found', function () {
    $mine = User::factory()->create();
    $theirs = User::factory()->create();

    $foreign = Person::factory()->for($theirs->workspace)->create();

    $this->actingAs($mine)
        ->get(route('people.index'))
        ->assertInertia(fn ($page) => $page->has('people.data', 0));

    $this->actingAs($mine)
        ->put(route('people.update', $foreign), [
            'type' => PersonType::Individual->value,
            'name' => 'Tentando editar dado alheio',
        ])
        ->assertNotFound();

    $this->actingAs($mine)
        ->delete(route('people.destroy', $foreign))
        ->assertNotFound();

    expect($foreign->refresh()->trashed())->toBeFalse();
});

test('an assistant may register and edit people', function () {
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);
    $person = Person::factory()->for($assistant->workspace)->create();

    $this->actingAs($assistant)
        ->put(route('people.update', $person), [
            'type' => $person->type->value,
            'name' => 'Editado pelo assistente',
            'document' => $person->document,
        ])
        ->assertSessionHasNoErrors();
});

test('an assistant may not delete a person', function () {
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);
    $person = Person::factory()->for($assistant->workspace)->create();

    $this->actingAs($assistant)
        ->delete(route('people.destroy', $person))
        ->assertForbidden();

    expect($person->refresh()->trashed())->toBeFalse();
});

test('a lawyer may delete a person', function () {
    $lawyer = User::factory()->create(['role' => UserRole::Lawyer]);
    $person = Person::factory()->for($lawyer->workspace)->create();

    $this->actingAs($lawyer)
        ->delete(route('people.destroy', $person))
        ->assertRedirect();

    expect($person->refresh()->trashed())->toBeTrue();
});
