import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import { DeadlineBadge } from './deadline-badge';

describe('DeadlineBadge', () => {
    it('shows a neutral placeholder when there is no deadline data yet', () => {
        render(<DeadlineBadge state={null} />);

        expect(screen.getByText('— sem prazo')).toBeInTheDocument();
    });

    it('renders the danger color for an overdue/due-today deadline', () => {
        const { container } = render(<DeadlineBadge state="danger" label="Vence hoje" />);

        expect(screen.getByText('Vence hoje')).toBeInTheDocument();
        expect(container.querySelector('.bg-deadline-danger')).not.toBeNull();
    });

    it('renders the warning color for a deadline within 7 days', () => {
        const { container } = render(<DeadlineBadge state="warning" label="Vence em 5 dias" />);

        expect(screen.getByText('Vence em 5 dias')).toBeInTheDocument();
        expect(container.querySelector('.bg-deadline-warning')).not.toBeNull();
    });

    it('renders the ok color for a deadline more than 7 days away', () => {
        const { container } = render(<DeadlineBadge state="ok" label="Vence em 30 dias" />);

        expect(screen.getByText('Vence em 30 dias')).toBeInTheDocument();
        expect(container.querySelector('.bg-deadline-ok')).not.toBeNull();
    });
});
