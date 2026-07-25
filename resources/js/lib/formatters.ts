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

    return (cents / 100).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
}
