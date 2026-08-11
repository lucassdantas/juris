import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import { BillingStatusBadge } from './status-badge';

describe('BillingStatusBadge', () => {
    it('renders the ok color for founding partner', () => {
        const { container } = render(<BillingStatusBadge status="founding_partner" label="Piloto (gratuito)" />);

        expect(screen.getByText('Piloto (gratuito)')).toBeInTheDocument();
        expect(container.querySelector('.bg-deadline-ok')).not.toBeNull();
    });

    it('renders the ok color for active', () => {
        const { container } = render(<BillingStatusBadge status="active" label="Em dia" />);

        expect(container.querySelector('.bg-deadline-ok')).not.toBeNull();
    });

    it('renders the warning color for trialing', () => {
        const { container } = render(<BillingStatusBadge status="trialing" label="Período de teste" />);

        expect(container.querySelector('.bg-deadline-warning')).not.toBeNull();
    });

    it('renders the danger color for past due, trial expired and canceled', () => {
        const pastDue = render(<BillingStatusBadge status="past_due" label="Pagamento atrasado" />);
        expect(pastDue.container.querySelector('.bg-deadline-danger')).not.toBeNull();
        pastDue.unmount();

        const trialExpired = render(<BillingStatusBadge status="trial_expired" label="Teste encerrado" />);
        expect(trialExpired.container.querySelector('.bg-deadline-danger')).not.toBeNull();
        trialExpired.unmount();

        const canceled = render(<BillingStatusBadge status="canceled" label="Assinatura cancelada" />);
        expect(canceled.container.querySelector('.bg-deadline-danger')).not.toBeNull();
    });
});
