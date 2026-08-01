/**
 * Display-only formatting. The backend is the source of truth for validation
 * and persistence — these helpers exist so the user sees familiar shapes
 * while typing.
 */

export function onlyDigits(value: string): string {
    return value.replace(/\D/g, '');
}

export function formatCpf(value: string): string {
    return onlyDigits(value)
        .slice(0, 11)
        .replace(/(\d{3})(\d)/, '$1.$2')
        .replace(/(\d{3})(\d)/, '$1.$2')
        .replace(/(\d{3})(\d{1,2})$/, '$1-$2');
}

export function formatCnpj(value: string): string {
    return onlyDigits(value)
        .slice(0, 14)
        .replace(/(\d{2})(\d)/, '$1.$2')
        .replace(/(\d{3})(\d)/, '$1.$2')
        .replace(/(\d{3})(\d)/, '$1/$2')
        .replace(/(\d{4})(\d{1,2})$/, '$1-$2');
}

export function formatDocument(value: string, type: 'individual' | 'company'): string {
    return type === 'company' ? formatCnpj(value) : formatCpf(value);
}

export function formatPhone(value: string): string {
    const digits = onlyDigits(value).slice(0, 11);

    if (digits.length <= 10) {
        return digits.replace(/(\d{2})(\d)/, '($1) $2').replace(/(\d{4})(\d{1,4})$/, '$1-$2');
    }

    return digits.replace(/(\d{2})(\d)/, '($1) $2').replace(/(\d{5})(\d{1,4})$/, '$1-$2');
}

export function formatZip(value: string): string {
    return onlyDigits(value).slice(0, 8).replace(/(\d{5})(\d{1,3})$/, '$1-$2');
}

/** NNNNNNN-DD.AAAA.J.TR.OOOO (Resolução CNJ 65/2008) — 20 digits total. */
export function formatCnj(value: string): string {
    return onlyDigits(value)
        .slice(0, 20)
        .replace(/(\d{7})(\d)/, '$1-$2')
        .replace(/(\d{7}-\d{2})(\d)/, '$1.$2')
        .replace(/(\d{7}-\d{2}\.\d{4})(\d)/, '$1.$2')
        .replace(/(\d{7}-\d{2}\.\d{4}\.\d)(\d)/, '$1.$2')
        .replace(/(\d{7}-\d{2}\.\d{4}\.\d\.\d{2})(\d)/, '$1.$2');
}

/** Cents (VO Money's storage unit) formatted as R$ for display. */
export function formatCentsAsCurrency(cents: number | null): string {
    if (cents === null) {
        return '';
    }

    // toLocaleString('pt-BR', {style:'currency'}) puts a non-breaking space
    // (code point 160) between "R$" and the number -- invisible in an editor,
    // but a silent trap for string comparisons, tests and the CSV export.
    // Normalize to a regular space so the string a developer types in code
    // is the string actually produced at runtime.
    const nonBreakingSpace = String.fromCharCode(160);

    return (cents / 100)
        .toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' })
        .split(nonBreakingSpace)
        .join(' ');
}

/**
 * Client-side mirror of App\ValueObjects\Money::fromInput (see its test for
 * the exhaustive case list) — accepts "1.234,56", "1234,56", "R$ 1.234,56",
 * a bare "1234" or US-style "1234.56". Whichever of ',' or '.' appears LAST
 * is the decimal separator; the other, if present too, is a thousands mark
 * and is discarded. Throws on empty, negative or malformed input, same as
 * the server — so MoneyInput can reject exactly what the backend would.
 */
export function parseCurrencyToCents(input: string): number {
    const trimmed = input.trim();

    if (trimmed === '') {
        throw new Error('Informe um valor.');
    }

    if (trimmed.includes('-')) {
        throw new Error('Valor monetário não pode ser negativo.');
    }

    const stripped = trimmed.replace(/[^0-9,.]/g, '');

    if (stripped === '') {
        throw new Error('Valor monetário inválido.');
    }

    const lastComma = stripped.lastIndexOf(',');
    const lastDot = stripped.lastIndexOf('.');

    let normalized: string;

    if (lastComma !== -1 && lastDot !== -1) {
        const decimalChar = lastComma > lastDot ? ',' : '.';
        const thousandChar = decimalChar === ',' ? '.' : ',';
        normalized = stripped.replaceAll(thousandChar, '').replaceAll(decimalChar, '.');
    } else if (lastComma !== -1) {
        normalized = stripped.replaceAll(',', '.');
    } else {
        normalized = stripped;
    }

    if (!/^\d+(\.\d{1,2})?$/.test(normalized)) {
        throw new Error('Valor monetário inválido.');
    }

    const [integerPart, fractionPart = '0'] = normalized.split('.');
    const cents = fractionPart.padEnd(2, '0').slice(0, 2);

    return Number.parseInt(integerPart, 10) * 100 + Number.parseInt(cents, 10);
}
