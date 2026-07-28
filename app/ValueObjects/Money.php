<?php

namespace App\ValueObjects;

use InvalidArgumentException;

/**
 * A monetary amount, always an integer number of centavos (CLAUDE.md rule 2:
 * float for money is a bug, no exceptions). Immutable — an instance that
 * exists is always a valid, non-negative amount.
 *
 * The method that justifies this VO existing is allocate(): splitting a total
 * into N installments so their sum is exactly the total, every time, with no
 * lost or invented centavo (100/3 = 34+33+33, never 33+33+33 = 99).
 */
final readonly class Money
{
    private function __construct(private int $cents) {}

    public static function fromCents(int $cents): self
    {
        if ($cents < 0) {
            throw new InvalidArgumentException("Valor monetário não pode ser negativo: {$cents} centavos.");
        }

        return new self($cents);
    }

    public static function zero(): self
    {
        return new self(0);
    }

    /**
     * Parses what a lawyer typed: "1.234,56", "1234,56", "R$ 1.234,56", a bare
     * "1234", or US-style "1234.56". Whichever of ',' or '.' appears LAST is
     * the decimal separator; the other, if also present, is a thousands
     * grouping mark and is discarded.
     */
    public static function fromInput(string $input): self
    {
        $trimmed = trim($input);

        if ($trimmed === '') {
            throw new InvalidArgumentException('Informe um valor.');
        }

        if (str_contains($trimmed, '-')) {
            throw new InvalidArgumentException("Valor monetário não pode ser negativo: {$input}.");
        }

        $stripped = preg_replace('/[^0-9,.]/', '', $trimmed) ?? '';

        if ($stripped === '') {
            throw new InvalidArgumentException("Valor monetário inválido: {$input}.");
        }

        $lastComma = strrpos($stripped, ',');
        $lastDot = strrpos($stripped, '.');

        if ($lastComma !== false && $lastDot !== false) {
            $decimalChar = $lastComma > $lastDot ? ',' : '.';
            $thousandChar = $decimalChar === ',' ? '.' : ',';
            $normalized = str_replace([$thousandChar, $decimalChar], ['', '.'], $stripped);
        } elseif ($lastComma !== false) {
            $normalized = str_replace(',', '.', $stripped);
        } else {
            $normalized = $stripped;
        }

        if (! preg_match('/^\d+(\.\d{1,2})?$/', $normalized)) {
            throw new InvalidArgumentException("Valor monetário inválido: {$input}.");
        }

        [$integerPart, $fractionPart] = array_pad(explode('.', $normalized, 2), 2, '0');
        $fractionPart = str_pad(substr($fractionPart, 0, 2), 2, '0');

        return new self(((int) $integerPart * 100) + (int) $fractionPart);
    }

    public function cents(): int
    {
        return $this->cents;
    }

    public function add(self $other): self
    {
        return new self($this->cents + $other->cents);
    }

    public function subtract(self $other): self
    {
        if ($other->cents > $this->cents) {
            throw new InvalidArgumentException('Resultado da subtração não pode ser negativo.');
        }

        return new self($this->cents - $other->cents);
    }

    /**
     * Splits into $parts installments whose sum is always exactly this amount
     * — the largest-remainder method. Every installment gets the integer
     * quotient; the leftover centavos (always fewer than $parts of them) go
     * one each to the first installments, so no centavo is lost or invented.
     *
     * @return list<self>
     */
    public function allocate(int $parts): array
    {
        if ($parts < 1) {
            throw new InvalidArgumentException("Número de parcelas deve ser ao menos 1: {$parts}.");
        }

        $base = intdiv($this->cents, $parts);
        $remainder = $this->cents % $parts;

        $installments = [];

        for ($i = 0; $i < $parts; $i++) {
            $installments[] = new self($base + ($i < $remainder ? 1 : 0));
        }

        return $installments;
    }

    public function equals(self $other): bool
    {
        return $this->cents === $other->cents;
    }

    public function isZero(): bool
    {
        return $this->cents === 0;
    }

    public function greaterThan(self $other): bool
    {
        return $this->cents > $other->cents;
    }

    public function lessThan(self $other): bool
    {
        return $this->cents < $other->cents;
    }

    public function formatted(): string
    {
        return 'R$ '.number_format($this->cents / 100, 2, ',', '.');
    }
}
