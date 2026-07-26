<?php

use App\Enums\HolidayScope;
use App\Models\AuditLog;
use App\Models\Holiday;
use App\Models\User;

test('the holidays page lists the workspace days alongside the national ones', function () {
    $user = User::factory()->create();
    $year = now()->year;

    Holiday::factory()->recycle($user->workspace)
        ->on("{$year}-08-12")
        ->named('Aniversário da cidade')
        ->create();

    $this->actingAs($user)
        ->get(route('holidays.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('settings/holidays')
            ->where('year', $year)
            ->has('holidays', 1)
            ->where('holidays.0.name', 'Aniversário da cidade')
            ->where('can_manage', true)
            // Tiradentes is computed, never stored.
            ->has('national', 14)
        );
});

test('registers a holiday for the workspace', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('holidays.store'), [
            'date' => '2026-08-12',
            'name' => 'Aniversário da cidade',
            'scope' => HolidayScope::Municipal->value,
            'recurs_annually' => true,
        ])
        ->assertRedirect();

    $holiday = Holiday::query()->sole();

    expect($holiday->name)->toBe('Aniversário da cidade')
        ->and($holiday->date->toDateString())->toBe('2026-08-12')
        ->and($holiday->scope)->toBe(HolidayScope::Municipal)
        ->and($holiday->recurs_annually)->toBeTrue()
        ->and($holiday->workspace_id)->toBe($user->workspace_id)
        ->and($holiday->created_by)->toBe($user->id);
});

test('registering and removing a holiday is audited', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('holidays.store'), [
        'date' => '2026-08-12',
        'name' => 'Aniversário da cidade',
        'scope' => HolidayScope::Municipal->value,
    ]);

    $holiday = Holiday::query()->sole();

    $this->actingAs($user)->delete(route('holidays.destroy', $holiday))->assertRedirect();

    expect(Holiday::count())->toBe(0)
        ->and(AuditLog::query()->where('action', 'holiday.created')->exists())->toBeTrue()
        ->and(AuditLog::query()->where('action', 'holiday.deleted')->exists())->toBeTrue();
});

test('a recurring holiday shows up in later years too', function () {
    $user = User::factory()->create();
    $year = now()->year;

    Holiday::factory()->recycle($user->workspace)
        ->on(($year - 3).'-08-12')
        ->named('Aniversário da cidade')
        ->recurring()
        ->create();

    $this->actingAs($user)
        ->get(route('holidays.index', ['ano' => $year + 1]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('holidays', 1)
            ->where('holidays.0.date', ($year + 1).'-08-12')
        );
});

test('a one-off holiday does not show up in another year', function () {
    $user = User::factory()->create();
    $year = now()->year;

    Holiday::factory()->recycle($user->workspace)->on("{$year}-08-12")->create();

    $this->actingAs($user)
        ->get(route('holidays.index', ['ano' => $year + 1]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('holidays', 0));
});

test('rejects an invalid holiday instead of storing it', function (array $payload, string $field) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('holidays.store'), $payload)
        ->assertSessionHasErrors($field);

    expect(Holiday::count())->toBe(0);
})->with([
    'no date' => [['name' => 'Feriado', 'scope' => 'municipal'], 'date'],
    'malformed date' => [['date' => '12/08/2026', 'name' => 'Feriado', 'scope' => 'municipal'], 'date'],
    'no name' => [['date' => '2026-08-12', 'scope' => 'municipal'], 'name'],
    'unknown scope' => [['date' => '2026-08-12', 'name' => 'Feriado', 'scope' => 'galactic'], 'scope'],
    // Already computed nationally — storing it would only confuse the calendar.
    'already a national holiday' => [['date' => '2026-04-21', 'name' => 'Tiradentes', 'scope' => 'municipal'], 'date'],
]);

test('refuses two holidays on the same day for the same workspace', function () {
    $user = User::factory()->create();

    Holiday::factory()->recycle($user->workspace)->on('2026-08-12')->create();

    $this->actingAs($user)
        ->post(route('holidays.store'), [
            'date' => '2026-08-12',
            'name' => 'Outro nome',
            'scope' => 'municipal',
        ])
        ->assertSessionHasErrors('date');

    expect(Holiday::count())->toBe(1);
});

test('the same date may be registered by two different workspaces', function () {
    $mine = User::factory()->create();
    $theirs = User::factory()->create();

    Holiday::factory()->recycle($theirs->workspace)->on('2026-08-12')->create();

    $this->actingAs($mine)
        ->post(route('holidays.store'), [
            'date' => '2026-08-12',
            'name' => 'Aniversário da minha cidade',
            'scope' => 'municipal',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(Holiday::withoutGlobalScope('workspace')->count())->toBe(2);
});
