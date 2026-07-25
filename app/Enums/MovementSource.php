<?php

namespace App\Enums;

enum MovementSource: string
{
    case Manual = 'manual';
    case CourtApi = 'court_api';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Manual',
            self::CourtApi => 'Tribunal (automático)',
        };
    }
}
