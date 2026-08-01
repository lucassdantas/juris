import { fireEvent, render, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';

import { MoneyInput } from './money-input';

function paste(input: HTMLElement, text: string) {
    fireEvent.paste(input, { clipboardData: { getData: () => text } });
}

describe('MoneyInput', () => {
    it('shows nothing for a zero/untouched value, not "R$ 0,00"', () => {
        render(<MoneyInput value={0} onChange={vi.fn()} />);

        expect(screen.getByRole('textbox')).toHaveValue('');
    });

    it('displays the formatted amount for a given value in cents', () => {
        render(<MoneyInput value={123456} onChange={vi.fn()} />);

        expect(screen.getByRole('textbox')).toHaveValue('R$ 1.234,56');
    });

    it('reads every digit present in the field as the new centavos value, ignoring formatting characters', () => {
        const onChange = vi.fn();
        render(<MoneyInput value={0} onChange={onChange} />);
        const input = screen.getByRole('textbox');

        fireEvent.change(input, { target: { value: '1' } });
        expect(onChange).toHaveBeenLastCalledWith(1);

        fireEvent.change(input, { target: { value: '100' } });
        expect(onChange).toHaveBeenLastCalledWith(100);

        fireEvent.change(input, { target: { value: 'R$ 1.234,56' } });
        expect(onChange).toHaveBeenLastCalledWith(123456);
    });

    it('clearing the field goes back to zero', () => {
        const onChange = vi.fn();
        render(<MoneyInput value={123456} onChange={onChange} />);

        fireEvent.change(screen.getByRole('textbox'), { target: { value: '' } });

        expect(onChange).toHaveBeenCalledWith(0);
    });

    it('pasting a fully formatted amount parses it as reais, not as raw digits', () => {
        const onChange = vi.fn();
        render(<MoneyInput value={0} onChange={onChange} />);

        paste(screen.getByRole('textbox'), 'R$ 1.234,56');

        expect(onChange).toHaveBeenCalledWith(123456);
    });

    it('pasting with a dot decimal (vírgula vs. ponto) also parses correctly', () => {
        const onChange = vi.fn();
        render(<MoneyInput value={0} onChange={onChange} />);

        paste(screen.getByRole('textbox'), '1234.56');

        expect(onChange).toHaveBeenCalledWith(123456);
    });

    it('lets a bare-digit paste through untouched, so it is read as already being centavos like typing', () => {
        const onChange = vi.fn();
        render(<MoneyInput value={0} onChange={onChange} />);

        paste(screen.getByRole('textbox'), '123456');

        // No ',' or '.' in the clipboard text: the paste handler does nothing
        // and lets the browser's own subsequent change event reach the same
        // digit model handleChange uses for typing (covered by the test
        // above) — critically, it must NOT reinterpret "123456" as reais.
        expect(onChange).not.toHaveBeenCalled();
    });

    it('pasting malformed formatted text is ignored by the smart parser, not crashing', () => {
        const onChange = vi.fn();
        render(<MoneyInput value={0} onChange={onChange} />);

        expect(() => paste(screen.getByRole('textbox'), 'R$ abc,de')).not.toThrow();
    });
});
