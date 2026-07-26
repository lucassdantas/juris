<?php

use App\Enums\UserRole;
use App\Models\Holiday;
use App\Models\User;

test('cannot reach a holiday from another workspace', function () {
    $mine = User::factory()->create();
    $theirs = User::factory()->create();

    $foreign = Holiday::factory()->recycle($theirs->workspace)->on('2026-08-12')->create();

    // The workspace global scope makes it unreachable — 404, never 403.
    $this->actingAs($mine)
        ->delete(route('holidays.destroy', $foreign))
        ->assertNotFound();

    expect(Holiday::withoutGlobalScope('workspace')->count())->toBe(1);
});

test("another workspace's holidays never appear in the listing", function () {
    $mine = User::factory()->create();
    $theirs = User::factory()->create();

    Holiday::factory()->recycle($theirs->workspace)
        ->on(now()->year.'-08-12')
        ->named('Feriado do outro escritório')
        ->create();

    $this->actingAs($mine)
        ->get(route('holidays.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('holidays', 0));
});

test('an assistant may see the calendar but not change it', function () {
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);

    $this->actingAs($assistant)
        ->get(route('holidays.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('can_manage', false));

    // Changing which days are business days moves every deadline the office
    // calculates from then on — an admin/lawyer decision.
    $this->actingAs($assistant)
        ->post(route('holidays.store'), [
            'date' => '2026-08-12',
            'name' => 'Feriado',
            'scope' => 'municipal',
        ])
        ->assertForbidden();

    $holiday = Holiday::factory()->recycle($assistant->workspace)->on('2026-09-10')->create();

    $this->actingAs($assistant)
        ->delete(route('holidays.destroy', $holiday))
        ->assertForbidden();

    expect(Holiday::count())->toBe(1);
});

test('a lawyer may manage the calendar', function () {
    $lawyer = User::factory()->create(['role' => UserRole::Lawyer]);

    $this->actingAs($lawyer)
        ->post(route('holidays.store'), [
            'date' => '2026-08-12',
            'name' => 'Aniversário da cidade',
            'scope' => 'municipal',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(Holiday::count())->toBe(1);
});

test('the holidays page requires authentication', function () {
    $this->get(route('holidays.index'))->assertRedirect(route('login'));
});
