<?php

use App\Actions\Deadlines\SendDailyDeadlineDigests;
use App\Enums\CalendarEventType;
use App\Models\CalendarEvent;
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
