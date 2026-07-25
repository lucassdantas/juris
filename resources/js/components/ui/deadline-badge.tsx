import { cn } from '@/lib/utils';
import { DeadlineState } from '@/types/legal-case';

interface DeadlineBadgeProps {
    state: DeadlineState;
    label?: string;
}

/**
 * The single semáforo de prazo used everywhere in the system (see
 * docs/design/design-system.md). `state` is null until Fase 3 wires
 * calendar_events — this shows a neutral state instead of guessing.
 */
export function DeadlineBadge({ state, label }: DeadlineBadgeProps) {
    if (state === null) {
        return <span className="text-muted-foreground inline-flex items-center gap-1.5 text-sm">— sem prazo</span>;
    }

    const colors: Record<Exclude<DeadlineState, null>, string> = {
        danger: 'bg-deadline-danger',
        warning: 'bg-deadline-warning',
        ok: 'bg-deadline-ok',
    };

    return (
        <span className="inline-flex items-center gap-1.5 text-sm">
            <span className={cn('size-2.5 shrink-0 rounded-full', colors[state])} aria-hidden />
            {label}
        </span>
    );
}
