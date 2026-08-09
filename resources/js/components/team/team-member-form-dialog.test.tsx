import { fireEvent, render, screen } from '@testing-library/react';
import React from 'react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import { RoleOption } from '@/types/team';

import { TeamMemberFormDialog } from './team-member-form-dialog';

// useForm real do Inertia depende de um contexto de página que o teste não
// monta — um substituto simples com useState real basta pra exercitar o
// alternador "Dar acesso ao sistema", que é a única lógica não-trivial daqui.
vi.mock('@inertiajs/react', () => ({
    useForm: (initial: Record<string, unknown>) => {
        const [data, setDataState] = React.useState(initial);

        const setData = (key: string | Record<string, unknown>, value?: unknown) => {
            if (typeof key === 'object') {
                setDataState((current) => ({ ...current, ...key }));
                return;
            }
            setDataState((current) => ({ ...current, [key]: value }));
        };

        return {
            data,
            setData,
            post: vi.fn(),
            put: vi.fn(),
            processing: false,
            errors: {},
            reset: vi.fn(),
            clearErrors: vi.fn(),
        };
    },
}));

const roles: RoleOption[] = [
    { value: 'admin', label: 'Administrador' },
    { value: 'lawyer', label: 'Advogado' },
    { value: 'assistant', label: 'Assistente' },
];

describe('TeamMemberFormDialog', () => {
    beforeEach(() => {
        vi.stubGlobal('route', vi.fn(() => '/equipe'));
    });

    it('cadastrando alguém novo, e-mail e papel só aparecem depois de marcar "dar acesso"', () => {
        render(<TeamMemberFormDialog open onOpenChange={() => {}} roles={roles} />);

        expect(screen.queryByLabelText('E-mail')).not.toBeInTheDocument();
        expect(screen.queryByLabelText('Papel')).not.toBeInTheDocument();

        fireEvent.click(screen.getByLabelText('Dar acesso ao sistema (enviar convite por e-mail)'));

        expect(screen.getByLabelText('E-mail')).toBeInTheDocument();
        expect(screen.getByLabelText('Papel')).toBeInTheDocument();
        expect(screen.getByLabelText('E-mail')).toBeRequired();
    });

    it('desmarcar "dar acesso" esconde e-mail e papel de novo', () => {
        render(<TeamMemberFormDialog open onOpenChange={() => {}} roles={roles} />);

        const toggle = screen.getByLabelText('Dar acesso ao sistema (enviar convite por e-mail)');
        fireEvent.click(toggle);
        expect(screen.getByLabelText('E-mail')).toBeInTheDocument();

        fireEvent.click(toggle);
        expect(screen.queryByLabelText('E-mail')).not.toBeInTheDocument();
    });

    it('editando um membro que já tem acesso, não mostra o alternador nem o e-mail', () => {
        render(
            <TeamMemberFormDialog
                open
                onOpenChange={() => {}}
                roles={roles}
                member={{
                    id: 1,
                    uuid: 'uuid-1',
                    name: 'Ana Souza',
                    oab_number: null,
                    email: 'ana@example.com',
                    phone: null,
                    title: null,
                    status: 'ativo',
                    status_label: 'Ativo',
                    role: 'lawyer',
                    role_label: 'Advogado',
                    invited_at: null,
                }}
            />,
        );

        expect(screen.queryByLabelText('Dar acesso ao sistema (enviar convite por e-mail)')).not.toBeInTheDocument();
        expect(screen.queryByLabelText('E-mail')).not.toBeInTheDocument();
    });

    it('editando um responsável sem acesso, o e-mail aparece como opcional, sem o alternador', () => {
        render(
            <TeamMemberFormDialog
                open
                onOpenChange={() => {}}
                roles={roles}
                member={{
                    id: 2,
                    uuid: 'uuid-2',
                    name: 'Bruno Reis',
                    oab_number: null,
                    email: null,
                    phone: null,
                    title: null,
                    status: 'sem_acesso',
                    status_label: 'Sem acesso',
                    role: null,
                    role_label: null,
                    invited_at: null,
                }}
            />,
        );

        expect(screen.queryByLabelText('Dar acesso ao sistema (enviar convite por e-mail)')).not.toBeInTheDocument();
        expect(screen.getByLabelText('E-mail (opcional)')).not.toBeRequired();
    });
});
