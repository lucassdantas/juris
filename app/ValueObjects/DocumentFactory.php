<?php

namespace App\ValueObjects;

use InvalidArgumentException;

/**
 * Builds a Cpf or Cnpj from raw user input, choosing by digit count.
 */
final class DocumentFactory
{
    /**
     * @throws InvalidArgumentException when the document is invalid
     */
    public static function fromString(string $raw): Document
    {
        $digits = preg_replace('/\D/', '', $raw) ?? '';

        return match (strlen($digits)) {
            Cpf::LENGTH => new Cpf($digits),
            Cnpj::LENGTH => new Cnpj($digits),
            default => throw new InvalidArgumentException(
                'Documento deve ser um CPF (11 dígitos) ou CNPJ (14 dígitos).'
            ),
        };
    }

    /**
     * Same as fromString(), but returns null instead of throwing.
     */
    public static function tryFromString(?string $raw): ?Document
    {
        if (blank($raw)) {
            return null;
        }

        try {
            return self::fromString($raw);
        } catch (InvalidArgumentException) {
            return null;
        }
    }
}
