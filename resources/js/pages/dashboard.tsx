import { Head } from '@inertiajs/react';
import { AlertTriangle, CalendarClock, Gavel, Plus } from 'lucide-react';
import { useState } from 'react';

import { EventCard } from '@/components/calendar/event-card';
import { EventFormDialog } from '@/components/calendar/event-form-dialog';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { CalendarEvent, EventFormOptions } from '@/types/calendar';

interface DashboardProps {
    today: string;
    overdue: CalendarEvent[];
    due_today: CalendarEvent[];
    upcoming: CalendarEvent[];
    today_agenda: CalendarEvent[];
    counters: { overdue: number; due_today: number; hearings_week: number };
    options: EventFormOptions;
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Meu Dia', href: '/dashboard' }];

function StatCard({ icon: Icon, label, value, tone }: { icon: typeof AlertTriangle; label: string; value: number; tone: string }) {
    return (
        <div className="border-border bg-card flex items-center gap-3 rounded-xl border p-4">
            <span className={`flex size-10 shrink-0 items-center justify-center rounded-lg ${tone}`}>
                <Icon className="size-5" aria-hidden />
            </span>
            <div>
                <p className="text-2xl font-semibold">{value}</p>
                <p className="text-muted-foreground text-sm">{label}</p>
            </div>
        </div>
    );
}

function EmptyState({ children }: { children: React.ReactNode }) {
    return <p className="text-muted-foreground rounded-lg border border-dashed p-6 text-center text-sm">{children}</p>;
}

export default function Dashboard({ today, overdue, due_today, upcoming, today_agenda, counters, options }: DashboardProps) {
    const [dialogOpen, setDialogOpen] = useState(false);
    const [editing, setEditing] = useState<CalendarEvent | null>(null);

    const openNew = () => {
        setEditing(null);
        setDialogOpen(true);
    };
    const openEdit = (event: CalendarEvent) => {
        setEditing(event);
        setDialogOpen(true);
    };

    const todayLabel = new Date(`${today}T00:00:00`).toLocaleDateString('pt-BR', {
        weekday: 'long',
        day: '2-digit',
        month: 'long',
    });

    const hasDeadlines = overdue.length > 0 || due_today.length > 0 || upcoming.length > 0;

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Meu Dia" />

            <div className="flex flex-1 flex-col gap-6 p-4">
                <header className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="font-serif text-3xl font-semibold">Meu Dia</h1>
                        <p className="text-muted-foreground text-sm capitalize">{todayLabel}</p>
                    </div>
                    <Button onClick={openNew}>
                        <Plus className="size-4" />
                        Novo compromisso
                    </Button>
                </header>

                <div className="grid gap-4 sm:grid-cols-3">
                    <StatCard icon={AlertTriangle} label="Prazos vencidos" value={counters.overdue} tone="bg-deadline-danger/15 text-deadline-danger" />
                    <StatCard icon={CalendarClock} label="Vencem hoje" value={counters.due_today} tone="bg-deadline-warning/15 text-deadline-warning" />
                    <StatCard icon={Gavel} label="Audiências na semana" value={counters.hearings_week} tone="bg-accent/15 text-accent" />
                </div>

                <div className="grid gap-6 lg:grid-cols-2">
                    <section className="flex flex-col gap-3">
                        <h2 className="font-serif text-xl font-semibold">Prazos</h2>

                        {!hasDeadlines && <EmptyState>Nenhum prazo em aberto. Respire fundo.</EmptyState>}

                        {overdue.length > 0 && (
                            <div className="flex flex-col gap-2">
                                <p className="text-deadline-danger text-xs font-semibold tracking-wide uppercase">Vencidos</p>
                                {overdue.map((event) => (
                                    <EventCard key={event.uuid} event={event} onEdit={openEdit} showDate />
                                ))}
                            </div>
                        )}

                        {due_today.length > 0 && (
                            <div className="flex flex-col gap-2">
                                <p className="text-deadline-warning text-xs font-semibold tracking-wide uppercase">Hoje</p>
                                {due_today.map((event) => (
                                    <EventCard key={event.uuid} event={event} onEdit={openEdit} />
                                ))}
                            </div>
                        )}

                        {upcoming.length > 0 && (
                            <div className="flex flex-col gap-2">
                                <p className="text-muted-foreground text-xs font-semibold tracking-wide uppercase">Próximos 7 dias</p>
                                {upcoming.map((event) => (
                                    <EventCard key={event.uuid} event={event} onEdit={openEdit} showDate />
                                ))}
                            </div>
                        )}
                    </section>

                    <section className="flex flex-col gap-3">
                        <h2 className="font-serif text-xl font-semibold">Agenda de hoje</h2>
                        {today_agenda.length === 0 ? (
                            <EmptyState>Nada marcado para hoje.</EmptyState>
                        ) : (
                            today_agenda.map((event) => <EventCard key={event.uuid} event={event} onEdit={openEdit} />)
                        )}
                    </section>
                </div>
            </div>

            <EventFormDialog open={dialogOpen} onOpenChange={setDialogOpen} options={options} event={editing} />
        </AppLayout>
    );
}
