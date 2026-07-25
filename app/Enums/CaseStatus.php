<?php

namespace App\Enums;

enum CaseStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Ativo',
            self::Suspended => 'Suspenso',
            self::Archived => 'Arquivado',
        };
    }
}
