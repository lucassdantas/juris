<?php

namespace App\Enums;

enum CasePartyRole: string
{
    case Plaintiff = 'plaintiff';
    case Defendant = 'defendant';
    case Client = 'client';
    case OpposingCounsel = 'opposing_counsel';
    case Expert = 'expert';
    case Witness = 'witness';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Plaintiff => 'Autor',
            self::Defendant => 'Réu',
            self::Client => 'Cliente',
            self::OpposingCounsel => 'Advogado da parte contrária',
            self::Expert => 'Perito',
            self::Witness => 'Testemunha',
            self::Other => 'Outro',
        };
    }
}
