<?php

namespace App\ValueObjects;

use App\Enums\PersonType;
use InvalidArgumentException;

/**
 * Brazilian company registry number.
 * Validated on construction — an instance is always a valid CNPJ.
 */
final readonly class Cnpj implements Document
{
    public const LENGTH = 14;

    private const FIRST_WEIGHTS = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];

    private const SECOND_WEIGHTS = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];

    private string $digits;

    public function __construct(string $raw)
    {
        $digits = preg_replace('/\D/', '', $raw) ?? '';

        if (! self::isValid($digits)) {
            throw new InvalidArgumentException("CNPJ inválido: {$raw}");
        }

        $this->digits = $digits;
    }

    public static function isValid(string $digits): bool
    {
        if (strlen($digits) !== self::LENGTH) {
            return false;
        }

        if (preg_match('/^(\d)\1{13}$/', $digits) === 1) {
            return false;
        }

        foreach ([self::FIRST_WEIGHTS, self::SECOND_WEIGHTS] as $weights) {
            $sum = 0;

            foreach ($weights as $i => $weight) {
                $sum += (int) $digits[$i] * $weight;
            }

            $remainder = $sum % 11;
            $checkDigit = $remainder < 2 ? 0 : 11 - $remainder;

            if ($checkDigit !== (int) $digits[count($weights)]) {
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
        return vsprintf('%s%s.%s%s%s.%s%s%s/%s%s%s%s-%s%s', str_split($this->digits));
    }

    public function type(): PersonType
    {
        return PersonType::Company;
    }
}
