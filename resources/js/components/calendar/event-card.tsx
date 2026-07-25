import { Link, router } from '@inertiajs/react';
import { Check, MapPin, Pencil, RotateCcw, Trash2 } from 'lucide-react';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { DeadlineBadge } from '@/components/ui/deadline-badge';
import { cn } from '@/lib/utils';
import { CalendarEvent } from '@/types/calendar';

interface EventCardProps {
    event: CalendarEvent;
    onEdit?: (event: CalendarEvent) => void;
    /** Show the date (Meu Dia lists span several days); off inside a single day. */
    showDate?: boolean;
}

const TYPE_VARIANT: Record<CalendarEvent['type'], 'default' | 'secondary' | 'outline'> = {
    fatal_deadline: 'default',
    hearing: 'outline',
    meeting: 'secondary',
    reminder: 'secondary',
};

function formatDate(iso: string): string {
    return new Date(`${iso}T00:00:00`).toLocaleDateString('pt-BR', { day: '2-digit', month: 'short' });
}

/** One event row, shared by Meu Dia, the weekly agenda and the case Hub. */
export function EventCard({ event, onEdit, showDate = false }: EventCardProps) {
    const complete = () => router.post(route('events.complete', event.uuid), {}, { preserveScroll: true });
    const reopen = () => router.post(route('events.reopen', event.uuid), {}, { preserveScroll: true });
    const remove = () => {
        if (confirm('Remover este compromisso?')) {
            router.delete(route('events.destroy', event.uuid), { preserveScroll: true });
        }
    };

    return (
        <div className={cn('border-border bg-card flex flex-col gap-2 rounded-lg border p-3', event.is_completed && 'opacity-60')}>
            <div className="flex items-start justify-between gap-2">
                <div className="min-w-0">
                    <p className={cn('truncate font-medium', event.is_completed && 'line-through')}>{event.title}</p>
                    <p className="text-muted-foreground truncate text-sm">
                        {showDate && <span className="font-mono">{formatDate(event.starts_on)} · </span>}
                        <span className="font-mono">{event.starts_time}</span>
                        {event.ends_time && <span className="font-mono">–{event.ends_time}</span>}
                        {event.legal_case && (
                            <>
                                {' · '}
                                <Link href={route('cases.show', event.legal_case.uuid)} className="hover:underline">
                                    {event.legal_case.title}
                                </Link>
                            </>
                        )}
                    </p>
                    {event.location && (
                        <p className="text-muted-foreground mt-0.5 flex items-center gap-1 text-xs">
                            <MapPin className="size-3" aria-hidden />
                            {event.location}
                        </p>
                    )}
                </div>

                <Badge variant={TYPE_VARIANT[event.type]} className="shrink-0">
                    {event.type_label}
                </Badge>
            </div>

            <div className="flex items-center justify-between gap-2">
                <div>
                    {event.counts_as_deadline && !event.is_completed && (
                        <DeadlineBadge state={event.deadline_state} label={event.deadline_label ?? undefined} />
                    )}
                    {event.is_completed && <span className="text-muted-foreground text-sm">Cumprido</span>}
                </div>

                <div className="flex items-center gap-1">
                    {event.counts_as_deadline &&
                        (event.is_completed ? (
                            <Button variant="ghost" size="sm" onClick={reopen} title="Reabrir">
                                <RotateCcw className="size-4" />
                            </Button>
                        ) : (
                            <Button variant="ghost" size="sm" onClick={complete} title="Marcar como cumprido">
                                <Check className="size-4" />
                            </Button>
                        ))}
                    {onEdit && (
                        <Button variant="ghost" size="sm" onClick={() => onEdit(event)} title="Editar">
                            <Pencil className="size-4" />
                        </Button>
                    )}
                    <Button variant="ghost" size="sm" onClick={remove} title="Remover">
                        <Trash2 className="size-4" />
                    </Button>
                </div>
            </div>
        </div>
    );
}
