<?php

namespace App\Enums;

enum CaseArea: string
{
    case Civil = 'civil';
    case Labor = 'labor';
    case Family = 'family';
    case Tax = 'tax';
    case Criminal = 'criminal';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Civil => 'Cível',
            self::Labor => 'Trabalhista',
            self::Family => 'Família',
            self::Tax => 'Tributário',
            self::Criminal => 'Criminal',
            self::Other => 'Outra',
        };
    }
}
