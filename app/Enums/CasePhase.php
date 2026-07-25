<?php

namespace App\Enums;

enum CasePhase: string
{
    case PreLitigation = 'pre_litigation';
    case Initial = 'initial';
    case Discovery = 'discovery';
    case Judgment = 'judgment';
    case Appeal = 'appeal';
    case Execution = 'execution';

    public function label(): string
    {
        return match ($this) {
            self::PreLitigation => 'Pré-processual',
            self::Initial => 'Fase inicial',
            self::Discovery => 'Instrução',
            self::Judgment => 'Julgamento',
            self::Appeal => 'Recurso',
            self::Execution => 'Execução',
        };
    }
}
