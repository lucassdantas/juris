import { describe, expect, it } from 'vitest';

import { formatCentsAsCurrency, formatCnj, formatCnpj, formatCpf, parseCurrencyToCents } from './formatters';

describe('formatCpf', () => {
    it('formats digit by digit while typing', () => {
        expect(formatCpf('1')).toBe('1');
        expect(formatCpf('123')).toBe('123');
        expect(formatCpf('1234')).toBe('123.4');
        expect(formatCpf('12345678900')).toBe('123.456.789-00');
    });

    it('accepts pasted values with punctuation already in place', () => {
        expect(formatCpf('123.456.789-00')).toBe('123.456.789-00');
    });

    it('ignores digits past the 11th', () => {
        expect(formatCpf('123456789001234')).toBe('123.456.789-00');
    });
});

describe('formatCnpj', () => {
    it('formats digit by digit while typing', () => {
        expect(formatCnpj('11')).toBe('11');
        expect(formatCnpj('11222333000181')).toBe('11.222.333/0001-81');
    });

    it('accepts pasted values with punctuation already in place', () => {
        expect(formatCnpj('11.222.333/0001-81')).toBe('11.222.333/0001-81');
    });
});

describe('formatCnj', () => {
    it('formats a full CNJ number typed as bare digits', () => {
        expect(formatCnj('08012345620268190001')).toBe('0801234-56.2026.8.19.0001');
    });

    it('accepts a value already punctuated', () => {
        expect(formatCnj('0801234-56.2026.8.19.0001')).toBe('0801234-56.2026.8.19.0001');
    });

    it('formats partial input while the user is still typing', () => {
        expect(formatCnj('0801234')).toBe('0801234');
        expect(formatCnj('080123456')).toBe('0801234-56');
    });
});

describe('formatCentsAsCurrency', () => {
    it('formats cents as BRL', () => {
        expect(formatCentsAsCurrency(123456)).toBe('R$ 1.234,56');
    });

    it('returns an empty string for null (no amount yet)', () => {
        expect(formatCentsAsCurrency(null)).toBe('');
    });

    it('formats zero as R$ 0,00, not an empty string', () => {
        expect(formatCentsAsCurrency(0)).toBe('R$ 0,00');
    });
});

describe('parseCurrencyToCents', () => {
    it.each([
        ['1.234,56', 123456],
        ['1234,56', 123456],
        ['R$ 1.234,56', 123456],
        ['R$1.234,56', 123456],
        ['  1.234,56  ', 123456],
        ['1.234.567,89', 123456789],
        ['0,01', 1],
        ['0,00', 0],
        ['1234', 123400],
        ['1234.56', 123456],
        ['1234,5', 123450],
    ])('parses %s as %i cents', (input, expected) => {
        expect(parseCurrencyToCents(input)).toBe(expected);
    });

    it.each(['', '   ', 'R$'])('rejects an empty amount (%s)', (input) => {
        expect(() => parseCurrencyToCents(input)).toThrow();
    });

    it('rejects a negative amount', () => {
        expect(() => parseCurrencyToCents('-100,00')).toThrow();
    });

    it('rejects an amount with more than two decimal digits', () => {
        expect(() => parseCurrencyToCents('12,345')).toThrow();
    });

    it('rejects non-numeric input', () => {
        expect(() => parseCurrencyToCents('não é dinheiro')).toThrow();
    });

    it('round-trips through formatCentsAsCurrency for whole reais and centavos', () => {
        expect(parseCurrencyToCents(formatCentsAsCurrency(123456))).toBe(123456);
        expect(parseCurrencyToCents(formatCentsAsCurrency(100000000))).toBe(100000000);
    });
});
