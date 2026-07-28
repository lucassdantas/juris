import { render, screen } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import { CalendarEvent } from '@/types/calendar';

import { EventCard } from './event-card';

vi.mock('@inertiajs/react', () => ({
    Link: ({ children, href }: { children: React.ReactNode; href: string }) => <a href={href}>{children}</a>,
    router: { post: vi.fn(), delete: vi.fn() },
}));

function makeEvent(overrides: Partial<CalendarEvent> = {}): CalendarEvent {
    return {
        uuid: 'evt-1',
        type: 'fatal_deadline',
        type_label: 'Prazo fatal',
        title: 'Contestação',
        location: null,
        notes: null,
        starts_at: '2026-07-26 23:59:59',
        starts_on: '2026-07-26',
        starts_time: '23:59',
        ends_at: null,
        ends_time: null,
        completed_at: null,
        is_completed: false,
        counts_as_deadline: true,
        deadline_state: 'danger',
        deadline_label: 'Vence hoje',
        ...overrides,
    };
}

describe('EventCard', () => {
    beforeEach(() => {
        vi.stubGlobal(
            'route',
            vi.fn((name: string) => `/mock/${name}`),
        );
    });

    it('shows the semáforo badge for a pending deadline', () => {
        render(<EventCard event={makeEvent()} />);

        expect(screen.getByText('Vence hoje')).toBeInTheDocument();
        expect(screen.queryByText('Cumprido')).not.toBeInTheDocument();
    });

    it('shows "Cumprido" instead of the badge once the deadline is completed', () => {
        render(<EventCard event={makeEvent({ is_completed: true, completed_at: '2026-07-26 10:00:00' })} />);

        expect(screen.getByText('Cumprido')).toBeInTheDocument();
        expect(screen.queryByText('Vence hoje')).not.toBeInTheDocument();
    });

    it('never shows the deadline badge for events that do not count as a deadline', () => {
        render(<EventCard event={makeEvent({ counts_as_deadline: false, type: 'meeting', deadline_state: null, deadline_label: null })} />);

        expect(screen.queryByText('Vence hoje')).not.toBeInTheDocument();
        expect(screen.queryByText('Cumprido')).not.toBeInTheDocument();
    });
});
