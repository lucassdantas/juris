<?php

namespace App\ValueObjects;

use App\Enums\PersonType;
use InvalidArgumentException;

/**
 * Brazilian individual taxpayer registry number.
 * Validated on construction — an instance is always a valid CPF.
 */
final readonly class Cpf implements Document
{
    public const LENGTH = 11;

    private string $digits;

    public function __construct(string $raw)
    {
        $digits = preg_replace('/\D/', '', $raw) ?? '';

        if (! self::isValid($digits)) {
            throw new InvalidArgumentException("CPF inválido: {$raw}");
        }

        $this->digits = $digits;
    }

    public static function isValid(string $digits): bool
    {
        if (strlen($digits) !== self::LENGTH) {
            return false;
        }

        // Repeated digits (000.000.000-00, 111.111.111-11...) pass the check
        // digit maths but are never issued.
        if (preg_match('/^(\d)\1{10}$/', $digits) === 1) {
            return false;
        }

        foreach ([9, 10] as $position) {
            $sum = 0;

            for ($i = 0; $i < $position; $i++) {
                $sum += (int) $digits[$i] * ($position + 1 - $i);
            }

            $remainder = ($sum * 10) % 11;
            $checkDigit = $remainder === 10 ? 0 : $remainder;

            if ($checkDigit !== (int) $digits[$position]) {
                return false;
            }
        }

        return true;
    }

    public function value(): string
    {
        return $this->digits;
    }

    public function formatted(): string
    {
        return vsprintf('%s%s%s.%s%s%s.%s%s%s-%s%s', str_split($this->digits));
    }

    public function type(): PersonType
    {
        return PersonType::Individual;
    }
}
