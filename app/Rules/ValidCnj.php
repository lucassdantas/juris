<?php

namespace App\Rules;

use App\ValueObjects\Cnj;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Validates a CNJ case number, including its check digit — a wrong number
 * points to the wrong case, which in a legal system means a missed deadline.
 */
class ValidCnj implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('Informe um número CNJ válido.');

            return;
        }

        $digits = preg_replace('/\D/', '', $value) ?? '';

        if (! Cnj::isValid($digits)) {
            $fail('Informe um número CNJ válido.');
        }
    }
}
