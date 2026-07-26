<?php

namespace App\Support\Deadlines;

/**
 * The single home of the domain timezone.
 *
 * Everything that decides what "today" means — the semáforo, the agenda
 * windows, the business-day engine, the daily digest — reads it from here and
 * never from config('app.timezone'). A legal deadline must not change day
 * because a server was configured in UTC, so the fuso is explicit in the
 * domain layer (CLAUDE.md rule 3).
 */
final class LegalTime
{
    public const TIMEZONE = 'America/Sao_Paulo';
}
