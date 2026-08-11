<?php

use App\Models\Person;
use App\Models\User;
use App\Models\Workspace;

beforeEach(function () {
    config(['billing.enabled' => true]);
});

test('com a flag desligada, nada trava mesmo com trial vencido', function () {
    config(['billing.enabled' => false]);

    $user = User::factory()->create(['workspace_id' => fn () => Workspace::factory()->create(['trial_ends_at' => now()->subDay()])->id]);

    $this->actingAs($user)
        ->post(route('people.store'), ['name' => 'Cliente Teste', 'type' => 'individual'])
        ->assertSessionHasNoErrors();
});

test('trial ainda em andamento não trava escrita', function () {
    $workspace = Workspace::factory()->create(['trial_ends_at' => now()->addDays(5)]);
    $user = User::factory()->create(['workspace_id' => $workspace->id]);

    $this->actingAs($user)
        ->post(route('people.store'), ['name' => 'Cliente Teste', 'type' => 'individual'])
        ->assertSessionHasNoErrors();
});

test('trial vencido trava escrita mas libera leitura', function () {
    $workspace = Workspace::factory()->create(['trial_ends_at' => now()->subDay()]);
    $user = User::factory()->create(['workspace_id' => $workspace->id]);
    Person::factory()->recycle($workspace)->create();

    $this->actingAs($user)->get(route('people.index'))->assertOk();

    $this->actingAs($user)
        ->post(route('people.store'), ['name' => 'Cliente Novo', 'type' => 'individual'])
        ->assertRedirect()
        ->assertSessionHas('error');

    expect(Person::query()->where('name', 'Cliente Novo')->exists())->toBeFalse();
});

test('founding partner nunca trava, mesmo com trial vencido', function () {
    $workspace = Workspace::factory()->create(['trial_ends_at' => now()->subDay(), 'is_founding_partner' => true]);
    $user = User::factory()->create(['workspace_id' => $workspace->id]);

    $this->actingAs($user)
        ->post(route('people.store'), ['name' => 'Cliente Teste', 'type' => 'individual'])
        ->assertSessionHasNoErrors();
});

test('logout continua liberado mesmo com o workspace travado', function () {
    $workspace = Workspace::factory()->create(['trial_ends_at' => now()->subDay()]);
    $user = User::factory()->create(['workspace_id' => $workspace->id]);

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect('/');
});
