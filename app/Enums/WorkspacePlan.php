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

    /**
     * Teto rígido de assentos pagos — null significa sem teto (cobra-se por
     * assento, sem limite). Individual é o advogado sozinho por definição;
     * mais gente com login precisa virar Escritório. Ver SeatLimitGuard.
     */
    public function maxSeats(): ?int
    {
        return match ($this) {
            self::Individual => 1,
            self::Office => null,
        };
    }
}
