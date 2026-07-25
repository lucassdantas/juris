<?php

use App\Enums\CalendarEventType;
use App\Models\CalendarEvent;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

function seedEvent(User $user, CalendarEventType $type, string $startsAt, ?string $completedAt = null): CalendarEvent
{
    return CalendarEvent::factory()->recycle($user->workspace)->create([
        'type' => $type,
        'starts_at' => $startsAt,
        'completed_at' => $completedAt,
    ]);
}

test('counts overdue, due-today and shows today\'s agenda', function () {
    $today = now();

    seedEvent($this->user, CalendarEventType::FatalDeadline, $today->copy()->subDays(2)->toDateTimeString());        // overdue
    seedEvent($this->user, CalendarEventType::FatalDeadline, $today->copy()->setTime(23, 59, 59)->toDateTimeString()); // due today
    seedEvent($this->user, CalendarEventType::FatalDeadline, $today->copy()->addDays(3)->toDateTimeString());        // upcoming
    seedEvent($this->user, CalendarEventType::Reminder, $today->copy()->setTime(9, 0)->toDateTimeString());          // today, not a deadline
    // A fulfilled overdue deadline must NOT be counted.
    seedEvent($this->user, CalendarEventType::FatalDeadline, $today->copy()->subDays(5)->toDateTimeString(), $today->copy()->subDays(4)->toDateTimeString());

    $this->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('counters.overdue', 1)
            ->where('counters.due_today', 1)
            ->has('upcoming', 1)
            ->has('today_agenda', 2) // the due-today deadline + the reminder
        );
});

test('scopes the cockpit to the current workspace', function () {
    $theirs = User::factory()->create();
    seedEvent($theirs, CalendarEventType::FatalDeadline, now()->subDays(1)->toDateTimeString());

    $this->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('counters.overdue', 0)
            ->where('counters.due_today', 0)
        );
});
