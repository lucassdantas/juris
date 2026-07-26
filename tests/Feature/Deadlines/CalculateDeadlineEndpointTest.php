<?php

use App\Models\Holiday;
use App\Models\User;

test('calculates a deadline in business days and explains the result', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson(route('deadlines.calculate'), [
            'reference_date' => '2026-03-06', // Friday
            'days' => 15,
            'rule' => 'intimation',
        ])
        ->assertOk()
        ->assertJson([
            'counting_starts_on' => '2026-03-09', // Monday
            'due_on' => '2026-03-27',             // Friday, three weeks later
            'requested_days' => 15,
            'effective_days' => 15,
            'doubled' => false,
        ]);
});

test('applies the DJe rule and the prazo em dobro', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson(route('deadlines.calculate'), [
            'reference_date' => '2026-03-06',
            'days' => 15,
            'rule' => 'dje_availability',
        ])
        ->assertOk()
        ->assertJson([
            'publication_date' => '2026-03-09',
            'counting_starts_on' => '2026-03-10',
            'due_on' => '2026-03-30',
        ]);

    $this->actingAs($user)
        ->postJson(route('deadlines.calculate'), [
            'reference_date' => '2026-03-06',
            'days' => 15,
            'rule' => 'intimation',
            'doubled' => true,
        ])
        ->assertOk()
        ->assertJson([
            'due_on' => '2026-04-20',
            'effective_days' => 30,
            'doubled' => true,
        ]);
});

test("the workspace's own holiday moves the calculated date", function () {
    $user = User::factory()->create();

    // Six business days from Friday 06/03/2026 normally end on Monday 16/03.
    $this->actingAs($user)
        ->postJson(route('deadlines.calculate'), [
            'reference_date' => '2026-03-06',
            'days' => 6,
            'rule' => 'intimation',
        ])
        ->assertOk()
        ->assertJson(['due_on' => '2026-03-16']);

    Holiday::factory()->recycle($user->workspace)
        ->on('2026-03-16')
        ->named('Aniversário da cidade')
        ->create();

    $this->actingAs($user)
        ->postJson(route('deadlines.calculate'), [
            'reference_date' => '2026-03-06',
            'days' => 6,
            'rule' => 'intimation',
        ])
        ->assertOk()
        ->assertJson(['due_on' => '2026-03-17']);
});

test("a holiday from another workspace never changes this workspace's count", function () {
    $mine = User::factory()->create();
    $theirs = User::factory()->create();

    // The other firm's city holiday sits right on my due date.
    Holiday::factory()->recycle($theirs->workspace)
        ->on('2026-03-16')
        ->named('Feriado do outro escritório')
        ->create();

    $this->actingAs($mine)
        ->postJson(route('deadlines.calculate'), [
            'reference_date' => '2026-03-06',
            'days' => 6,
            'rule' => 'intimation',
        ])
        ->assertOk()
        // Unmoved: their calendar is none of my business.
        ->assertJson(['due_on' => '2026-03-16']);

    // And the reverse: their count does see it.
    $this->actingAs($theirs)
        ->postJson(route('deadlines.calculate'), [
            'reference_date' => '2026-03-06',
            'days' => 6,
            'rule' => 'intimation',
        ])
        ->assertOk()
        ->assertJson(['due_on' => '2026-03-17']);
});

test('a recurring holiday of the workspace applies in the calculated year', function () {
    $user = User::factory()->create();

    Holiday::factory()->recycle($user->workspace)
        ->on('2020-03-16') // registered years ago, repeats annually
        ->named('Aniversário da cidade')
        ->recurring()
        ->create();

    $this->actingAs($user)
        ->postJson(route('deadlines.calculate'), [
            'reference_date' => '2026-03-06',
            'days' => 6,
            'rule' => 'intimation',
        ])
        ->assertOk()
        ->assertJson(['due_on' => '2026-03-17']);
});

test('rejects invalid input instead of guessing a date', function (array $payload) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson(route('deadlines.calculate'), $payload)
        ->assertStatus(422);
})->with([
    'no date' => [['days' => 15, 'rule' => 'intimation']],
    'malformed date' => [['reference_date' => '06/03/2026', 'days' => 15, 'rule' => 'intimation']],
    'zero days' => [['reference_date' => '2026-03-06', 'days' => 0, 'rule' => 'intimation']],
    'negative days' => [['reference_date' => '2026-03-06', 'days' => -5, 'rule' => 'intimation']],
    'absurd days' => [['reference_date' => '2026-03-06', 'days' => 5000, 'rule' => 'intimation']],
    'fractional days' => [['reference_date' => '2026-03-06', 'days' => 1.5, 'rule' => 'intimation']],
    'unknown rule' => [['reference_date' => '2026-03-06', 'days' => 15, 'rule' => 'telepathy']],
]);

test('the calculator requires authentication', function () {
    $this->postJson(route('deadlines.calculate'), [
        'reference_date' => '2026-03-06',
        'days' => 15,
        'rule' => 'intimation',
    ])->assertUnauthorized();
});
