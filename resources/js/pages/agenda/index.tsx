import { Head, router } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, Plus } from 'lucide-react';
import { useState } from 'react';

import { EventCard } from '@/components/calendar/event-card';
import { EventFormDialog } from '@/components/calendar/event-form-dialog';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { AgendaDay, CalendarEvent, EventFormOptions } from '@/types/calendar';

interface AgendaProps {
    week: { start: string; end: string };
    days: AgendaDay[];
    nav: { previous: string; next: string; today: string };
    options: EventFormOptions;
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Agenda', href: '/agenda' }];

function goToWeek(semana: string) {
    router.get(route('agenda.index', { semana }), {}, { preserveState: true });
}

function dayHeading(date: string): { weekday: string; day: string } {
    const d = new Date(`${date}T00:00:00`);
    return {
        weekday: d.toLocaleDateString('pt-BR', { weekday: 'short' }).replace('.', ''),
        day: d.toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit' }),
    };
}

function rangeLabel(start: string, end: string): string {
    const opts: Intl.DateTimeFormatOptions = { day: '2-digit', month: 'short' };
    const s = new Date(`${start}T00:00:00`).toLocaleDateString('pt-BR', opts);
    const e = new Date(`${end}T00:00:00`).toLocaleDateString('pt-BR', opts);
    return `${s} – ${e}`;
}

export default function Agenda({ week, days, nav, options }: AgendaProps) {
    const [dialogOpen, setDialogOpen] = useState(false);
    const [editing, setEditing] = useState<CalendarEvent | null>(null);
    const todayIso = nav.today;

    const openNew = () => {
        setEditing(null);
        setDialogOpen(true);
    };
    const openEdit = (event: CalendarEvent) => {
        setEditing(event);
        setDialogOpen(true);
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Agenda" />

            <div className="flex flex-1 flex-col gap-6 p-4">
                <header className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="font-serif text-3xl font-semibold">Agenda</h1>
                        <p className="text-muted-foreground text-sm">{rangeLabel(week.start, week.end)}</p>
                    </div>

                    <div className="flex items-center gap-2">
                        <Button variant="outline" size="icon" onClick={() => goToWeek(nav.previous)} aria-label="Semana anterior">
                            <ChevronLeft className="size-4" />
                        </Button>
                        <Button variant="outline" onClick={() => goToWeek(nav.today)}>
                            Hoje
                        </Button>
                        <Button variant="outline" size="icon" onClick={() => goToWeek(nav.next)} aria-label="Próxima semana">
                            <ChevronRight className="size-4" />
                        </Button>
                        <Button onClick={openNew}>
                            <Plus className="size-4" />
                            Novo
                        </Button>
                    </div>
                </header>

                <div className="grid gap-3 md:grid-cols-7">
                    {days.map((day) => {
                        const heading = dayHeading(day.date);
                        const isToday = day.date === todayIso;

                        return (
                            <div
                                key={day.date}
                                className={`border-border flex min-h-40 flex-col gap-2 rounded-xl border p-2 ${isToday ? 'border-accent bg-accent/5' : 'bg-card'}`}
                            >
                                <div className="flex items-baseline justify-between px-1">
                                    <span className="text-sm font-semibold capitalize">{heading.weekday}</span>
                                    <span className="text-muted-foreground font-mono text-xs">{heading.day}</span>
                                </div>

                                <div className="flex flex-col gap-2">
                                    {day.events.length === 0 ? (
                                        <span className="text-muted-foreground px-1 text-xs">—</span>
                                    ) : (
                                        day.events.map((event) => <EventCard key={event.uuid} event={event} onEdit={openEdit} />)
                                    )}
                                </div>
                            </div>
                        );
                    })}
                </div>
            </div>

            <EventFormDialog open={dialogOpen} onOpenChange={setDialogOpen} options={options} event={editing} />
        </AppLayout>
    );
}
