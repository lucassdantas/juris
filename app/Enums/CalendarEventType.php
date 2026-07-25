<?php

namespace App\Enums;

enum CalendarEventType: string
{
    case FatalDeadline = 'fatal_deadline';
    case Hearing = 'hearing';
    case Meeting = 'meeting';
    case Reminder = 'reminder';

    public function label(): string
    {
        return match ($this) {
            self::FatalDeadline => 'Prazo fatal',
            self::Hearing => 'Audiência',
            self::Meeting => 'Reunião',
            self::Reminder => 'Lembrete',
        };
    }

    /**
     * Only fatal deadlines and hearings light the semáforo — they are the two
     * unmissable, date-critical events (a peça to file, a court date to attend).
     * Meetings and reminders live in the agenda but never color a case.
     */
    public function countsAsDeadline(): bool
    {
        return match ($this) {
            self::FatalDeadline, self::Hearing => true,
            self::Meeting, self::Reminder => false,
        };
    }

    /**
     * Time of day applied when the user gives only a date. A fatal deadline
     * runs until the very end of its day (23:59:59); anything else defaults to
     * the start of the work day. Interpreted in the domain timezone.
     */
    public function defaultTime(): string
    {
        return match ($this) {
            self::FatalDeadline => '23:59:59',
            default => '09:00:00',
        };
    }
}
