<?php

namespace App\Enums;

/**
 * Reach of a holiday registered by a workspace. National holidays are NOT here
 * — they are computed in code (see NationalHolidays), so this enum only covers
 * what varies from office to office.
 */
enum HolidayScope: string
{
    case State = 'state';
    case Municipal = 'municipal';
    case Court = 'court';

    public function label(): string
    {
        return match ($this) {
            self::State => 'Estadual',
            self::Municipal => 'Municipal',
            self::Court => 'Suspensão do tribunal',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $scope) => ['value' => $scope->value, 'label' => $scope->label()],
            self::cases(),
        );
    }
}
