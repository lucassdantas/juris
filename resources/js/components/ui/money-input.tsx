import { ClipboardEvent } from 'react';

import { Input } from '@/components/ui/input';
import { formatCentsAsCurrency, parseCurrencyToCents } from '@/lib/formatters';

interface MoneyInputProps {
    id?: string;
    /** Cents — the only unit this component speaks to the outside. */
    value: number;
    onChange: (cents: number) => void;
    disabled?: boolean;
    required?: boolean;
    placeholder?: string;
    className?: string;
}

/**
 * Types in reais, stores in centavos — the only place in the financeiro
 * where money is entered as text.
 *
 * Every keystroke is read as another digit of the amount in centavos: the
 * calculator/POS convention, where typing 1 2 3 4 5 6 builds "R$ 1,00" →
 * "R$ 12,00" → … → "R$ 1.234,56", always shifting left. This is a fully
 * controlled input — the displayed text is always exactly
 * formatCentsAsCurrency(value), nothing buffered locally — which is what
 * makes reformatting on every keystroke coherent instead of fighting the
 * user's typing (a free-form parse of "1", then "12", then "123,4" would
 * reformat into a different shape after every character).
 *
 * Pasting a fully formatted amount ("R$ 1.234,56") is handled separately: if
 * the clipboard text carries a ',' or '.', it goes through
 * parseCurrencyToCents (the client mirror of App\ValueObjects\Money::fromInput)
 * instead of the digit model. A bare digit paste ("123456") is treated as
 * already being centavos, exactly like typing those digits one by one.
 */
export function MoneyInput({ id, value, onChange, disabled, required, placeholder, className }: MoneyInputProps) {
    const handleChange = (raw: string) => {
        const digits = raw.replace(/\D/g, '');

        onChange(digits === '' ? 0 : Number(digits.slice(0, 15)));
    };

    const handlePaste = (event: ClipboardEvent<HTMLInputElement>) => {
        const pasted = event.clipboardData.getData('text');

        if (!/[,.]/.test(pasted)) {
            return; // Bare digits: let onChange's digit model read it, same as typing.
        }

        try {
            onChange(parseCurrencyToCents(pasted));
            event.preventDefault();
        } catch {
            // Not a valid formatted amount — let the browser paste it raw and
            // fall back to the digit model above.
        }
    };

    return (
        <Input
            id={id}
            inputMode="numeric"
            value={value > 0 ? formatCentsAsCurrency(value) : ''}
            onChange={(e) => handleChange(e.target.value)}
            onPaste={handlePaste}
            disabled={disabled}
            required={required}
            placeholder={placeholder ?? 'R$ 0,00'}
            className={className}
        />
    );
}
