import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import { TeamMemberStatusBadge } from './status-badge';

describe('TeamMemberStatusBadge', () => {
    it('renders the neutral color for sem acesso', () => {
        const { container } = render(<TeamMemberStatusBadge status="sem_acesso" label="Sem acesso" />);

        expect(screen.getByText('Sem acesso')).toBeInTheDocument();
        expect(container.querySelector('.bg-muted-foreground\\/40')).not.toBeNull();
    });

    it('renders the warning color for convite pendente', () => {
        const { container } = render(<TeamMemberStatusBadge status="pendente" label="Convite pendente" />);

        expect(screen.getByText('Convite pendente')).toBeInTheDocument();
        expect(container.querySelector('.bg-deadline-warning')).not.toBeNull();
    });

    it('renders the ok color for ativo', () => {
        const { container } = render(<TeamMemberStatusBadge status="ativo" label="Ativo" />);

        expect(screen.getByText('Ativo')).toBeInTheDocument();
        expect(container.querySelector('.bg-deadline-ok')).not.toBeNull();
    });

    it('renders the danger color for desativado', () => {
        const { container } = render(<TeamMemberStatusBadge status="desativado" label="Desativado" />);

        expect(screen.getByText('Desativado')).toBeInTheDocument();
        expect(container.querySelector('.bg-deadline-danger')).not.toBeNull();
    });
});
