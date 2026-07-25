<?php

namespace App\Queries;

use App\Enums\CalendarEventType;
use App\Models\CalendarEvent;
use App\Support\Deadlines\DeadlineCalculator;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Reads the agenda for the current workspace (relies on the BelongsToWorkspace
 * global scope). Day windows are computed in the explicit domain timezone so
 * "today" and "this week" mean the São Paulo calendar day, never the server's.
 *
 * The daily digest does NOT use this class — it runs outside an authenticated
 * request and iterates workspaces itself (see SendDailyDeadlineDigests).
 */
class AgendaQuery
{
    private string $tz = DeadlineCalculator::TIMEZONE;

    /** Pending fatal deadlines / hearings whose day is already past. */
    public function overdue(): Collection
    {
        return $this->deadlineBase()
            ->where('starts_at', '<', $this->startOfToday()->toDateTimeString())
            ->orderBy('starts_at')
            ->get();
    }

    /** Pending fatal deadlines / hearings due on the São Paulo "today". */
    public function dueToday(): Collection
    {
        return $this->deadlineBase()
            ->whereBetween('starts_at', [
                $this->startOfToday()->toDateTimeString(),
                $this->startOfToday()->endOfDay()->toDateTimeString(),
            ])
            ->orderBy('starts_at')
            ->get();
    }

    /** Pending deadlines coming up within the next $days days (excluding today). */
    public function upcoming(int $days = 7): Collection
    {
        return $this->deadlineBase()
            ->whereBetween('starts_at', [
                $this->startOfToday()->addDay()->toDateTimeString(),
                $this->startOfToday()->addDays($days)->endOfDay()->toDateTimeString(),
            ])
            ->orderBy('starts_at')
            ->get();
    }

    /** Every event (any type) on a given day. */
    public function day(CarbonInterface $day): Collection
    {
        $start = CarbonImmutable::instance($day)->setTimezone($this->tz)->startOfDay();

        return $this->base()
            ->whereBetween('starts_at', [
                $start->toDateTimeString(),
                $start->endOfDay()->toDateTimeString(),
            ])
            ->orderBy('starts_at')
            ->get();
    }

    /** Every event in the Monday–Sunday week that contains $anchor. */
    public function week(CarbonInterface $anchor): Collection
    {
        [$start, $end] = $this->weekBounds($anchor);

        return $this->base()
            ->whereBetween('starts_at', [$start->toDateTimeString(), $end->toDateTimeString()])
            ->orderBy('starts_at')
            ->get();
    }

    /** Count of hearings scheduled in the week containing $anchor (today by default). */
    public function hearingsInWeek(?CarbonInterface $anchor = null): int
    {
        [$start, $end] = $this->weekBounds($anchor ?? $this->startOfToday());

        return CalendarEvent::query()
            ->where('type', CalendarEventType::Hearing->value)
            ->whereBetween('starts_at', [$start->toDateTimeString(), $end->toDateTimeString()])
            ->count();
    }

    /**
     * @return array{start: CarbonImmutable, end: CarbonImmutable}
     */
    public function weekRange(CarbonInterface $anchor): array
    {
        [$start, $end] = $this->weekBounds($anchor);

        return ['start' => $start, 'end' => $end];
    }

    private function base()
    {
        return CalendarEvent::query()->with(['legalCase', 'assignedTo']);
    }

    private function deadlineBase()
    {
        return $this->base()->deadlineType()->pending();
    }

    private function startOfToday(): CarbonImmutable
    {
        return CarbonImmutable::now($this->tz)->startOfDay();
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function weekBounds(CarbonInterface $anchor): array
    {
        $anchor = CarbonImmutable::instance($anchor)->setTimezone($this->tz);

        return [
            $anchor->startOfWeek(CarbonInterface::MONDAY),
            $anchor->endOfWeek(CarbonInterface::SUNDAY),
        ];
    }
}
