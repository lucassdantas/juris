<?php

namespace App\Actions\Deadlines;

use App\Models\CalendarEvent;
use App\Models\TeamMember;
use App\Models\User;
use App\Models\Workspace;
use App\Notifications\DailyDeadlineDigest;
use App\Support\Deadlines\LegalTime;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Builds and sends the daily deadline digest, one workspace at a time.
 *
 * This runs from a scheduled command with NO authenticated user, so the
 * BelongsToWorkspace global scope is inert — every query filters workspace_id
 * EXPLICITLY. Getting this wrong would leak one firm's deadlines into another's
 * inbox, so tenant scoping is asserted by DailyDeadlineDigestTest.
 *
 * Each recipient's digest is split in two: "Seus prazos" (assigned to them, or
 * from a case they are responsible for) and "Do escritório" (everything else).
 * Nobody stops seeing a deadline — in a ten-person firm an undifferentiated
 * list becomes noise people skim, and the day their own deadline is in it they
 * miss it. Filtering deadlines OUT would be worse: a colleague on holiday would
 * take their deadlines off everyone's radar.
 */
class SendDailyDeadlineDigests
{
    public function execute(): void
    {
        $tz = LegalTime::TIMEZONE;
        $startOfToday = CarbonImmutable::now($tz)->startOfDay();
        $endOfToday = $startOfToday->endOfDay();

        Workspace::query()->each(function (Workspace $workspace) use ($startOfToday, $endOfToday) {
            $this->sendFor($workspace, $startOfToday, $endOfToday);
        });
    }

    private function sendFor(Workspace $workspace, CarbonImmutable $startOfToday, CarbonImmutable $endOfToday): void
    {
        $base = CalendarEvent::query()
            ->where('workspace_id', $workspace->id)
            ->deadlineType()
            ->pending()
            // legalCase.responsible_id decides "mine" for a case deadline with
            // no explicit assignee; eager-loaded to keep this a fixed number of
            // queries per workspace.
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

        // user_id => team_member_id, in one query. A user without a team member
        // simply has nothing "of their own" and gets the whole office section.
        $memberByUser = TeamMember::query()
            ->withoutGlobalScope('workspace')
            ->where('workspace_id', $workspace->id)
            ->whereNotNull('user_id')
            ->pluck('id', 'user_id');

        // The content now differs per user, so this can no longer be a single
        // collective Notification::send.
        foreach ($users as $user) {
            $memberId = $memberByUser[$user->id] ?? null;

            $user->notify(new DailyDeadlineDigest(
                overdue: $overdue,
                dueToday: $dueToday,
                mine: $this->ownedBy($overdue->concat($dueToday), $memberId),
            ));
        }
    }

    /**
     * Ids of the events that belong to $memberId — either assigned directly or
     * on a case they are responsible for.
     *
     * @param  Collection<int, CalendarEvent>  $events
     * @return list<int>
     */
    private function ownedBy(Collection $events, ?int $memberId): array
    {
        if ($memberId === null) {
            return [];
        }

        return $events
            ->filter(fn (CalendarEvent $event) => $event->assigned_to === $memberId
                || $event->legalCase?->responsible_id === $memberId)
            ->pluck('id')
            ->all();
    }
}
