<?php

namespace App\Rules;

use App\Enums\PersonType;
use App\ValueObjects\Cnpj;
use App\ValueObjects\Cpf;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Validates a CPF or CNPJ, optionally enforcing the one matching the
 * person type the user selected (a company must not carry a CPF).
 */
class ValidDocument implements ValidationRule
{
    public function __construct(private readonly ?PersonType $expectedType = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('O documento informado é inválido.');

            return;
        }

        $digits = preg_replace('/\D/', '', $value) ?? '';

        $isValid = match ($this->expectedType) {
            PersonType::Individual => Cpf::isValid($digits),
            PersonType::Company => Cnpj::isValid($digits),
            null => Cpf::isValid($digits) || Cnpj::isValid($digits),
        };

        if ($isValid) {
            return;
        }

        $fail(match ($this->expectedType) {
            PersonType::Individual => 'Informe um CPF válido.',
            PersonType::Company => 'Informe um CNPJ válido.',
            null => 'Informe um CPF ou CNPJ válido.',
        });
    }
}
