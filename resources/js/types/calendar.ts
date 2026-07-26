/** Mirrors the calendar/agenda API Resources under app/Http/Resources. */

export type CalendarEventType = 'fatal_deadline' | 'hearing' | 'meeting' | 'reminder';

/** The three semáforo states (null is handled at the badge boundary). */
export type DeadlineStateValue = 'danger' | 'warning' | 'ok';

/** Compact shape for the case semáforo (list + Hub). Null = no pending deadline. */
export interface DeadlineBadgeData {
    state: DeadlineStateValue;
    label: string;
    date: string;
    type: CalendarEventType;
    type_label: string;
    title: string;
}

export interface CalendarEvent {
    uuid: string;
    type: CalendarEventType;
    type_label: string;
    title: string;
    location: string | null;
    notes: string | null;
    starts_at: string;
    starts_on: string;
    starts_time: string;
    ends_at: string | null;
    ends_time: string | null;
    completed_at: string | null;
    is_completed: boolean;
    counts_as_deadline: boolean;
    deadline_state: DeadlineStateValue | null;
    deadline_label: string | null;
    // Present only where the relation is loaded (Meu Dia, Agenda). Absent on the
    // Hub, where the case is already the context.
    legal_case?: { uuid: string; title: string } | null;
    assigned_to?: { uuid: string; name: string } | null;
}

export interface EventFormOptions {
    types: { value: CalendarEventType; label: string }[];
    cases: { id: number; uuid: string; title: string }[];
    team_members: { id: number; uuid: string; name: string }[];
}

/** What the date typed into the deadline wizard means (CPC art. 224). */
export type DeadlineStartRule = 'intimation' | 'dje_availability';

/** A day the count skipped, and why — shown so the lawyer can audit the result. */
export interface SkippedDay {
    date: string;
    reason: string;
}

/** Response of POST agenda/prazos/calcular — the answer plus its reasoning. */
export interface DeadlineComputation {
    reference: string;
    rule: DeadlineStartRule;
    rule_label: string;
    publication_date: string;
    counting_starts_on: string;
    due_on: string;
    requested_days: number;
    effective_days: number;
    doubled: boolean;
    skipped: SkippedDay[];
}

/** A workspace holiday row in Configurações → Feriados. */
export interface Holiday {
    uuid: string;
    date: string;
    name: string;
    scope: string;
    scope_label: string;
    recurs_annually: boolean;
}

export interface AgendaDay {
    date: string;
    events: CalendarEvent[];
}

export interface DeadlineDigestItem {
    title: string;
    label: string;
    date: string;
    case: string | null;
    /** Assigned to this user, or from a case they are responsible for. */
    mine: boolean;
}

export interface NotificationItem {
    id: string;
    read: boolean;
    created_at: string;
    data: {
        type: string;
        title: string;
        overdue_count?: number;
        due_today_count?: number;
        mine_count?: number;
        items?: DeadlineDigestItem[];
    };
}

export interface NotificationsBell {
    unread_count: number;
    items: NotificationItem[];
}
