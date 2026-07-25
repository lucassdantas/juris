<?php

use App\Enums\CalendarEventType;
use App\Models\CalendarEvent;
use App\Models\LegalCase;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

function caseWithDeadline(User $user, CalendarEventType $type, string $startsAt, ?string $completedAt = null): LegalCase
{
    $case = LegalCase::factory()->recycle($user->workspace)->create();

    CalendarEvent::factory()->recycle($user->workspace)->create([
        'legal_case_id' => $case->id,
        'type' => $type,
        'starts_at' => $startsAt,
        'completed_at' => $completedAt,
    ]);

    return $case;
}

test('a deadline due today lights the case red', function () {
    caseWithDeadline($this->user, CalendarEventType::FatalDeadline, now()->setTime(23, 59, 59)->toDateTimeString());

    $this->get(route('cases.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('cases.data.0.next_deadline.state', 'danger'));
});

test('a hearing within seven days lights the case amber', function () {
    caseWithDeadline($this->user, CalendarEventType::Hearing, now()->addDays(5)->toDateTimeString());

    $this->get(route('cases.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('cases.data.0.next_deadline.state', 'warning'));
});

test('a case with no events shows no deadline', function () {
    LegalCase::factory()->recycle($this->user->workspace)->create();

    $this->get(route('cases.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('cases.data.0.next_deadline', null));
});

test('a fulfilled deadline no longer colors the case', function () {
    caseWithDeadline(
        $this->user,
        CalendarEventType::FatalDeadline,
        now()->subDays(1)->toDateTimeString(),
        now()->subDays(1)->toDateTimeString(),
    );

    $this->get(route('cases.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('cases.data.0.next_deadline', null));
});

test('an overdue, uncompleted deadline is the one surfaced, in red', function () {
    $case = LegalCase::factory()->recycle($this->user->workspace)->create();

    // A far-future pending deadline and an overdue one on the same case.
    CalendarEvent::factory()->recycle($this->user->workspace)->create([
        'legal_case_id' => $case->id,
        'type' => CalendarEventType::FatalDeadline,
        'starts_at' => now()->addDays(10)->toDateTimeString(),
    ]);
    CalendarEvent::factory()->recycle($this->user->workspace)->create([
        'legal_case_id' => $case->id,
        'type' => CalendarEventType::FatalDeadline,
        'starts_at' => now()->subDays(3)->toDateTimeString(),
        'title' => 'Prazo vencido',
    ]);

    $this->get(route('cases.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('cases.data.0.next_deadline.state', 'danger')
            ->where('cases.data.0.next_deadline.title', 'Prazo vencido'));
});

test('deadlines from another workspace never leak into a case badge', function () {
    // My case with no events.
    LegalCase::factory()->recycle($this->user->workspace)->create();

    // Another firm with its own case and a red-hot deadline.
    $theirs = User::factory()->create();
    caseWithDeadline($theirs, CalendarEventType::FatalDeadline, now()->toDateTimeString());

    $this->get(route('cases.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('cases.data', 1)
            ->where('cases.data.0.next_deadline', null));
});
