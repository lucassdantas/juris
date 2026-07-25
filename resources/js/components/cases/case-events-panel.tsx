import { Plus } from 'lucide-react';
import { useState } from 'react';

import { EventCard } from '@/components/calendar/event-card';
import { EventFormDialog } from '@/components/calendar/event-form-dialog';
import { Button } from '@/components/ui/button';
import { CalendarEvent, EventFormOptions } from '@/types/calendar';

interface CaseEventsPanelProps {
    caseUuid: string;
    events: CalendarEvent[];
    options: EventFormOptions;
}

/** Agenda & prazos of a single case, inside the Hub. */
export function CaseEventsPanel({ caseUuid, events, options }: CaseEventsPanelProps) {
    const [dialogOpen, setDialogOpen] = useState(false);
    const [editing, setEditing] = useState<CalendarEvent | null>(null);
    const caseId = options.cases.find((c) => c.uuid === caseUuid)?.id ?? null;

    const openNew = () => {
        setEditing(null);
        setDialogOpen(true);
    };
    const openEdit = (event: CalendarEvent) => {
        setEditing(event);
        setDialogOpen(true);
    };

    return (
        <div className="border-border bg-card flex flex-col gap-4 rounded-xl border p-4">
            <div className="flex items-center justify-between">
                <h2 className="text-sm font-semibold">Agenda & prazos</h2>
                <Button size="sm" onClick={openNew}>
                    <Plus className="size-4" />
                    Novo compromisso
                </Button>
            </div>

            {events.length === 0 ? (
                <p className="text-muted-foreground rounded-lg border border-dashed p-6 text-center text-sm">
                    Nenhum prazo ou compromisso neste processo.
                </p>
            ) : (
                <div className="flex flex-col gap-2">
                    {events.map((event) => (
                        <EventCard key={event.uuid} event={event} onEdit={openEdit} showDate />
                    ))}
                </div>
            )}

            <EventFormDialog open={dialogOpen} onOpenChange={setDialogOpen} options={options} event={editing} defaultCaseId={caseId} />
        </div>
    );
}
