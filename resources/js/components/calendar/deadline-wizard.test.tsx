import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import { DeadlineComputation } from '@/types/calendar';

import { DeadlineWizard } from './deadline-wizard';

const postJson = vi.fn();

vi.mock('@/lib/http', () => ({
    postJson: (...args: unknown[]) => postJson(...args),
}));

function computation(overrides: Partial<DeadlineComputation> = {}): DeadlineComputation {
    return {
        reference: '2026-03-06',
        rule: 'intimation',
        rule_label: 'Intimação / publicação',
        publication_date: '2026-03-06',
        counting_starts_on: '2026-03-09',
        due_on: '2026-03-27',
        requested_days: 15,
        effective_days: 15,
        doubled: false,
        skipped: [{ date: '2026-03-14', reason: 'Sábado' }],
        ...overrides,
    };
}

async function fillReferenceDate() {
    fireEvent.change(screen.getByLabelText('Data'), { target: { value: '2026-03-06' } });
}

describe('DeadlineWizard', () => {
    beforeEach(() => {
        postJson.mockReset();
        vi.stubGlobal('route', vi.fn(() => '/agenda/prazos/calcular'));
    });

    it('shows the counting-start date and due date for the intimação rule', async () => {
        postJson.mockResolvedValue(computation());
        const onApply = vi.fn();

        render(<DeadlineWizard onApply={onApply} />);
        await fillReferenceDate();
        fireEvent.click(screen.getByRole('button', { name: 'Calcular' }));

        await waitFor(() => expect(screen.getByText('27 de março de 2026', { exact: false })).toBeInTheDocument());
        expect(screen.queryByText('Publicação:')).not.toBeInTheDocument();
        expect(screen.getByText('09/03')).toBeInTheDocument();
    });

    it('shows the publication date too for the DJe rule (one extra business day, art. 224 §2º)', async () => {
        postJson.mockResolvedValue(
            computation({
                rule: 'dje_availability',
                counting_starts_on: '2026-03-10',
                due_on: '2026-03-30',
            }),
        );

        render(<DeadlineWizard onApply={vi.fn()} />);
        await fillReferenceDate();
        fireEvent.click(screen.getByRole('button', { name: 'Calcular' }));

        await waitFor(() => expect(screen.getByText('Publicação:')).toBeInTheDocument());
        expect(screen.getByText('10/03')).toBeInTheDocument();
    });

    it('sends doubled=true when the "prazo em dobro" checkbox is checked', async () => {
        postJson.mockResolvedValue(computation({ doubled: true, requested_days: 30, effective_days: 30 }));

        render(<DeadlineWizard onApply={vi.fn()} />);
        await fillReferenceDate();
        fireEvent.click(screen.getByLabelText('Prazo em dobro', { exact: false }));
        fireEvent.click(screen.getByRole('button', { name: 'Calcular' }));

        await waitFor(() => expect(postJson).toHaveBeenCalledWith('/agenda/prazos/calcular', expect.objectContaining({ doubled: true })));
    });

    it('lists the skipped days so the lawyer can audit the calculation', async () => {
        postJson.mockResolvedValue(computation({ skipped: [{ date: '2026-03-14', reason: 'Sábado' }] }));

        render(<DeadlineWizard onApply={vi.fn()} />);
        await fillReferenceDate();
        fireEvent.click(screen.getByRole('button', { name: 'Calcular' }));

        await waitFor(() => expect(screen.getByText('1 dia pulado — confira')).toBeInTheDocument());
        expect(screen.getByText('Sábado')).toBeInTheDocument();
    });

    it('lets the lawyer apply the calculated date, and never applies it by itself', async () => {
        postJson.mockResolvedValue(computation());
        const onApply = vi.fn();

        render(<DeadlineWizard onApply={onApply} />);
        await fillReferenceDate();
        fireEvent.click(screen.getByRole('button', { name: 'Calcular' }));

        await waitFor(() => screen.getByRole('button', { name: 'Usar esta data' }));
        expect(onApply).not.toHaveBeenCalled();

        fireEvent.click(screen.getByRole('button', { name: 'Usar esta data' }));
        expect(onApply).toHaveBeenCalledWith('2026-03-27');
    });

    it('shows a friendly error message when the calculation fails', async () => {
        postJson.mockRejectedValue(new Error('boom'));

        render(<DeadlineWizard onApply={vi.fn()} />);
        await fillReferenceDate();
        fireEvent.click(screen.getByRole('button', { name: 'Calcular' }));

        await waitFor(() =>
            expect(screen.getByText('Não foi possível calcular. Confira a data e a quantidade de dias úteis.')).toBeInTheDocument(),
        );
    });
});
