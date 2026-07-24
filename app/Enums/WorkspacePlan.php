<?php

namespace App\Enums;

enum WorkspacePlan: string
{
    case Individual = 'individual';
    case Office = 'office';

    public function label(): string
    {
        return match ($this) {
            self::Individual => 'Individual',
            self::Office => 'Escritório',
        };
    }
}
