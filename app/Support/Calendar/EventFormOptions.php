<?php

namespace App\Support\Calendar;

use App\Enums\CalendarEventType;
use App\Models\LegalCase;
use App\Models\TeamMember;

/**
 * Shared option lists for the "novo/editar evento" form, reused by Meu Dia,
 * the weekly agenda and the case Hub so the form behaves identically everywhere.
 */
class EventFormOptions
{
    /**
     * @return array<string, mixed>
     */
    public static function build(): array
    {
        return [
            'types' => collect(CalendarEventType::cases())
                ->map(fn (CalendarEventType $t) => ['value' => $t->value, 'label' => $t->label()])
                ->values(),
            'cases' => LegalCase::query()
                ->orderBy('title')
                ->get(['id', 'uuid', 'title'])
                ->map(fn (LegalCase $c) => ['id' => $c->id, 'uuid' => $c->uuid, 'title' => $c->title])
                ->values(),
            'team_members' => TeamMember::query()
                ->orderBy('name')
                ->get(['id', 'uuid', 'name'])
                ->map(fn (TeamMember $m) => ['id' => $m->id, 'uuid' => $m->uuid, 'name' => $m->name])
                ->values(),
        ];
    }
}
