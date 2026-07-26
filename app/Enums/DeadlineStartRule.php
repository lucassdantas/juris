<?php

namespace App\Enums;

/**
 * What the date typed by the lawyer means — which decides where the count
 * starts (CPC art. 224).
 */
enum DeadlineStartRule: string
{
    /** The lawyer was served / the decision was published on that date. */
    case Intimation = 'intimation';

    /**
     * The decision was made available in the Diário de Justiça eletrônico on
     * that date. Art. 224 §2º: publication is the FIRST BUSINESS DAY after
     * availability — so this rule costs one extra business day before the
     * count even begins. Mistaking one for the other is the classic way to
     * lose a deadline by hand.
     */
    case DjeAvailability = 'dje_availability';

    public function label(): string
    {
        return match ($this) {
            self::Intimation => 'Intimação / publicação',
            self::DjeAvailability => 'Disponibilização no DJe',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::Intimation => 'A contagem começa no primeiro dia útil seguinte a esta data.',
            self::DjeAvailability => 'A publicação é o primeiro dia útil seguinte (art. 224 §2º); a contagem começa no dia útil seguinte a ela.',
        };
    }
}
