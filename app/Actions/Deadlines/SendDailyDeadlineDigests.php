<?php

namespace App\Actions\Deadlines;

use App\Models\CalendarEvent;
use App\Models\User;
use App\Models\Workspace;
use App\Notifications\DailyDeadlineDigest;
use App\Support\Deadlines\DeadlineCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;

/**
 * Builds and sends the daily deadline digest, one workspace at a time.
 *
 * This runs from a scheduled command with NO authenticated user, so the
 * BelongsToWorkspace global scope is inert — every query filters workspace_id
 * EXPLICITLY. Getting this wrong would leak one firm's deadlines into another's
 * inbox, so tenant scoping is asserted by DailyDeadlineDigestTest.
 */
class SendDailyDeadlineDigests
{
    public function execute(): void
    {
        $tz = DeadlineCalculator::TIMEZONE;
        $startOfToday = CarbonImmutable::now($tz)->startOfDay();
        $endOfToday = $startOfToday->endOfDay();

        Workspace::query()->each(function (Workspace $workspace) use ($startOfToday, $endOfToday) {
            $base = CalendarEvent::query()
                ->where('workspace_id', $workspace->id)
                ->deadlineType()
                ->pending()
                ->with('legalCase');

            $overdue = (clone $base)
                ->where('starts_at', '<', $startOfToday->toDateTimeString())
                ->orderBy('starts_at')
                ->get();

            $dueToday = (clone $base)
                ->whereBetween('starts_at', [$startOfToday->toDateTimeString(), $endOfToday->toDateTimeString()])
                ->orderBy('starts_at')
                ->get();

            if ($overdue->isEmpty() && $dueToday->isEmpty()) {
                return;
            }

            $users = User::query()->where('workspace_id', $workspace->id)->get();

            if ($users->isEmpty()) {
                return;
            }

            Notification::send($users, new DailyDeadlineDigest($overdue, $dueToday));
        });
    }
}
