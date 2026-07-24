<?php

namespace App\ValueObjects;

use App\Enums\PersonType;

/**
 * CPF or CNPJ. An existing instance is always a valid document — validation
 * happens in the constructor, so nothing downstream needs to re-check.
 *
 * Stored as digits only; formatted only for display.
 */
interface Document
{
    /** Digits only, as persisted. */
    public function value(): string;

    /** Human formatting for the UI (000.000.000-00 / 00.000.000/0000-00). */
    public function formatted(): string;

    public function type(): PersonType;
}
