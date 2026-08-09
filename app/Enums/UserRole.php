<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Lawyer = 'lawyer';
    case Assistant = 'assistant';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrador',
            self::Lawyer => 'Advogado',
            self::Assistant => 'Assistente',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $role) => ['value' => $role->value, 'label' => $role->label()],
            self::cases(),
        );
    }
}
