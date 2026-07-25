<?php

namespace App\ValueObjects;

use InvalidArgumentException;

/**
 * CNJ case number (Resolução CNJ 65/2008): NNNNNNN-DD.AAAA.J.TR.OOOO.
 * Validated on construction — an instance is always a valid CNJ number.
 */
final readonly class Cnj
{
    public const LENGTH = 20;

    private string $digits;

    public function __construct(string $raw)
    {
        $digits = preg_replace('/\D/', '', $raw) ?? '';

        if (! self::isValid($digits)) {
            throw new InvalidArgumentException("Número CNJ inválido: {$raw}");
        }

        $this->digits = $digits;
    }

    public static function isValid(string $digits): bool
    {
        if (strlen($digits) !== self::LENGTH) {
            return false;
        }

        $sequential = substr($digits, 0, 7);
        $checkDigit = substr($digits, 7, 2);
        $year = substr($digits, 9, 4);
        $segment = substr($digits, 13, 1);
        $court = substr($digits, 14, 2);
        $unit = substr($digits, 16, 4);

        return $checkDigit === self::checkDigitFor($sequential, $year, $segment, $court, $unit);
    }

    /**
     * Mod-97-10 (ISO 7064) check digit, computed digit by digit so no
     * integer larger than a single digit's contribution is ever held —
     * portable regardless of platform int size.
     */
    private static function checkDigitFor(string $sequential, string $year, string $segment, string $court, string $unit): string
    {
        $base = $sequential.$year.$segment.$court.$unit.'00';

        $remainder = 0;

        foreach (str_split($base) as $digit) {
            $remainder = ($remainder * 10 + (int) $digit) % 97;
        }

        return str_pad((string) ((98 - $remainder) % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function tryFrom(?string $raw): ?self
    {
        if (blank($raw)) {
            return null;
        }

        try {
            return new self($raw);
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    public function value(): string
    {
        return $this->digits;
    }

    public function formatted(): string
    {
        return vsprintf('%s-%s.%s.%s.%s.%s', [
            substr($this->digits, 0, 7),
            substr($this->digits, 7, 2),
            substr($this->digits, 9, 4),
            substr($this->digits, 13, 1),
            substr($this->digits, 14, 2),
            substr($this->digits, 16, 4),
        ]);
    }

    public function sequential(): string
    {
        return substr($this->digits, 0, 7);
    }

    public function year(): string
    {
        return substr($this->digits, 9, 4);
    }

    public function segment(): string
    {
        return substr($this->digits, 13, 1);
    }

    public function court(): string
    {
        return substr($this->digits, 14, 2);
    }

    public function unit(): string
    {
        return substr($this->digits, 16, 4);
    }
}
