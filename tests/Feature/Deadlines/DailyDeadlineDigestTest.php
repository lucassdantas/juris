<?php

use App\Actions\Deadlines\SendDailyDeadlineDigests;
use App\Enums\CalendarEventType;
use App\Models\CalendarEvent;
use App\Models\LegalCase;
use App\Models\TeamMember;
use App\Models\User;
use App\Notifications\DailyDeadlineDigest;
use Illuminate\Support\Facades\Notification;

test('sends a digest only to users who have overdue or due-today deadlines', function () {
    Notification::fake();

    $withDeadlines = User::factory()->create();
    CalendarEvent::factory()->recycle($withDeadlines->workspace)->create([
        'type' => CalendarEventType::FatalDeadline,
        'starts_at' => now()->subDays(2)->toDateTimeString(),
    ]);
    CalendarEvent::factory()->recycle($withDeadlines->workspace)->create([
        'type' => CalendarEventType::FatalDeadline,
        'starts_at' => now()->setTime(23, 59, 59)->toDateTimeString(),
    ]);

    // Another firm, no deadlines at all.
    $withoutDeadlines = User::factory()->create();

    app(SendDailyDeadlineDigests::class)->execute();

    Notification::assertSentTo($withDeadlines, DailyDeadlineDigest::class, function (DailyDeadlineDigest $n) {
        return $n->overdue->count() === 1 && $n->dueToday->count() === 1;
    });

    Notification::assertNotSentTo($withoutDeadlines, DailyDeadlineDigest::class);
});

test('never mixes one firm\'s deadlines into another firm\'s digest', function () {
    Notification::fake();

    $firmA = User::factory()->create();
    CalendarEvent::factory()->recycle($firmA->workspace)->create([
        'type' => CalendarEventType::FatalDeadline,
        'starts_at' => now()->subDay()->toDateTimeString(),
        'title' => 'Prazo do escritório A',
    ]);

    $firmB = User::factory()->create();
    CalendarEvent::factory()->recycle($firmB->workspace)->create([
        'type' => CalendarEventType::FatalDeadline,
        'starts_at' => now()->subDay()->toDateTimeString(),
        'title' => 'Prazo do escritório B',
    ]);

    app(SendDailyDeadlineDigests::class)->execute();

    $onlyOwnWorkspace = fn (User $recipient) => function (DailyDeadlineDigest $n) use ($recipient) {
        return $n->overdue->concat($n->dueToday)
            ->every(fn (CalendarEvent $e) => $e->workspace_id === $recipient->workspace_id);
    };

    Notification::assertSentTo($firmA, DailyDeadlineDigest::class, $onlyOwnWorkspace($firmA));
    Notification::assertSentTo($firmB, DailyDeadlineDigest::class, $onlyOwnWorkspace($firmB));
});

test('marks as "mine" the deadlines assigned to the recipient', function () {
    Notification::fake();

    $user = User::factory()->create();
    $member = TeamMember::factory()->recycle($user->workspace)->create(['user_id' => $user->id]);

    $mineEvent = CalendarEvent::factory()->recycle($user->workspace)->create([
        'type' => CalendarEventType::FatalDeadline,
        'starts_at' => now()->subDay()->toDateTimeString(),
        'assigned_to' => $member->id,
        'title' => 'Contestação minha',
    ]);

    $colleagueEvent = CalendarEvent::factory()->recycle($user->workspace)->create([
        'type' => CalendarEventType::FatalDeadline,
        'starts_at' => now()->subDay()->toDateTimeString(),
        'assigned_to' => null,
        'title' => 'Prazo de outra pessoa',
    ]);

    app(SendDailyDeadlineDigests::class)->execute();

    Notification::assertSentTo($user, DailyDeadlineDigest::class, function (DailyDeadlineDigest $n) use ($mineEvent, $colleagueEvent) {
        $payload = $n->toArray($n);
        $items = collect($payload['items']);

        return $n->mine === [$mineEvent->id]
            && $payload['mine_count'] === 1
            // Nothing is filtered out: the colleague's deadline is still there.
            && $items->count() === 2
            && $items->firstWhere('title', 'Prazo de outra pessoa')['mine'] === false
            // And the recipient's own comes first.
            && $items->first()['title'] === 'Contestação minha'
            && $items->firstWhere('title', $colleagueEvent->title) !== null;
    });
});

test('a deadline of a case the user is responsible for also counts as theirs', function () {
    Notification::fake();

    $user = User::factory()->create();
    $member = TeamMember::factory()->recycle($user->workspace)->create(['user_id' => $user->id]);

    $case = LegalCase::factory()->recycle($user->workspace)->create(['responsible_id' => $member->id]);

    // No explicit assignee — it is "mine" because the case is mine.
    $event = CalendarEvent::factory()->recycle($user->workspace)->create([
        'type' => CalendarEventType::FatalDeadline,
        'starts_at' => now()->subDay()->toDateTimeString(),
        'legal_case_id' => $case->id,
        'assigned_to' => null,
    ]);

    app(SendDailyDeadlineDigests::class)->execute();

    Notification::assertSentTo(
        $user,
        DailyDeadlineDigest::class,
        fn (DailyDeadlineDigest $n) => $n->mine === [$event->id],
    );
});

test('every user of the firm still receives every deadline of the firm', function () {
    Notification::fake();

    $owner = User::factory()->create();
    $colleague = User::factory()->recycle($owner->workspace)->create();

    $ownerMember = TeamMember::factory()->recycle($owner->workspace)->create(['user_id' => $owner->id]);

    // Assigned to the owner: the colleague must still see it — a deadline of a
    // teammate on holiday cannot fall off everyone else's radar.
    CalendarEvent::factory()->recycle($owner->workspace)->create([
        'type' => CalendarEventType::FatalDeadline,
        'starts_at' => now()->subDay()->toDateTimeString(),
        'assigned_to' => $ownerMember->id,
    ]);

    app(SendDailyDeadlineDigests::class)->execute();

    Notification::assertSentTo($colleague, DailyDeadlineDigest::class, function (DailyDeadlineDigest $n) {
        $items = collect($n->toArray($n)['items']);

        return $items->count() === 1 && $items->first()['mine'] === false;
    });
});

test('a user without a team member gets everything in the office section', function () {
    Notification::fake();

    $user = User::factory()->create(); // no TeamMember linked

    CalendarEvent::factory()->recycle($user->workspace)->create([
        'type' => CalendarEventType::FatalDeadline,
        'starts_at' => now()->subDay()->toDateTimeString(),
    ]);

    app(SendDailyDeadlineDigests::class)->execute();

    Notification::assertSentTo($user, DailyDeadlineDigest::class, function (DailyDeadlineDigest $n) {
        $payload = $n->toArray($n);

        return $n->mine === [] && $payload['mine_count'] === 0 && count($payload['items']) === 1;
    });
});

test("a team member of another firm never marks this firm's deadlines as mine", function () {
    Notification::fake();

    $mine = User::factory()->create();
    $theirs = User::factory()->create();

    // Same user id space, different workspace: if the map were built without
    // filtering workspace_id, this member could claim the other firm's events.
    TeamMember::factory()->recycle($theirs->workspace)->create(['user_id' => $mine->id]);

    CalendarEvent::factory()->recycle($mine->workspace)->create([
        'type' => CalendarEventType::FatalDeadline,
        'starts_at' => now()->subDay()->toDateTimeString(),
    ]);

    app(SendDailyDeadlineDigests::class)->execute();

    Notification::assertSentTo($mine, DailyDeadlineDigest::class, fn (DailyDeadlineDigest $n) => $n->mine === []);
});

test('sends nothing when no deadline is pending', function () {
    Notification::fake();

    $user = User::factory()->create();
    // Only a future deadline and a completed one — neither is overdue/today.
    CalendarEvent::factory()->recycle($user->workspace)->create([
        'type' => CalendarEventType::FatalDeadline,
        'starts_at' => now()->addDays(10)->toDateTimeString(),
    ]);

    app(SendDailyDeadlineDigests::class)->execute();

    Notification::assertNothingSent();
});
