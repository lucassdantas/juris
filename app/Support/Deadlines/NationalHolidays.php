<?php

namespace App\Support\Deadlines;

use Carbon\CarbonImmutable;

/**
 * Brazilian nationwide non-working days for court purposes, for any year.
 *
 * Computed, never seeded and never fetched: the fixed dates are federal law and
 * the movable ones derive from Easter by arithmetic. A holiday table would need
 * a seed every December (debt that silently expires), and an external API would
 * make a fatal deadline depend on the network being up and right — the one
 * dependency this calculation must not have.
 *
 * Easter is computed with the Anonymous Gregorian algorithm in plain PHP: the
 * `calendar` extension (easter_days) is NOT enabled in this project's php.ini
 * and we are not adding a deployment requirement for four dates a year.
 *
 * CPC art. 216 counts as forensic holidays, beyond those declared by law, the
 * days with no court business — which is why Carnaval (Monday/Tuesday), Ash
 * Wednesday, Good Friday and Corpus Christi are here even though only Good
 * Friday is a civil national holiday. Anything narrower (a state holiday, a
 * local court's portaria) is per-workspace data — see Holiday/HolidayCalendar.
 */
final class NationalHolidays
{
    /** Fixed civil holidays: [month, day, name]. */
    private const FIXED = [
        [1, 1, 'Confraternização Universal'],
        [4, 21, 'Tiradentes'],
        [5, 1, 'Dia do Trabalho'],
        [9, 7, 'Independência do Brasil'],
        [10, 12, 'Nossa Senhora Aparecida'],
        [11, 2, 'Finados'],
        [11, 15, 'Proclamação da República'],
        [12, 25, 'Natal'],
    ];

    /** Consciência Negra became a national holiday with Lei 14.759/2023. */
    private const BLACK_AWARENESS_FROM_YEAR = 2024;

    /**
     * Every national non-working day of $year, keyed by 'Y-m-d'.
     *
     * @return array<string, string> date => name
     */
    public static function forYear(int $year): array
    {
        $holidays = [];

        foreach (self::FIXED as [$month, $day, $name]) {
            $holidays[self::date($year, $month, $day)->toDateString()] = $name;
        }

        if ($year >= self::BLACK_AWARENESS_FROM_YEAR) {
            $holidays[self::date($year, 11, 20)->toDateString()] = 'Consciência Negra';
        }

        $easter = self::easter($year);

        // Movable feasts, all defined by their offset from Easter Sunday.
        $movable = [
            -48 => 'Carnaval',
            -47 => 'Carnaval',
            -46 => 'Quarta-feira de Cinzas',
            -2 => 'Sexta-feira Santa',
            60 => 'Corpus Christi',
        ];

        foreach ($movable as $offset => $name) {
            $holidays[$easter->addDays($offset)->toDateString()] = $name;
        }

        ksort($holidays);

        return $holidays;
    }

    /** Easter Sunday of $year (Anonymous Gregorian / Meeus algorithm). */
    public static function easter(int $year): CarbonImmutable
    {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);

        $month = intdiv($h + $l - 7 * $m + 114, 31);
        $day = (($h + $l - 7 * $m + 114) % 31) + 1;

        return self::date($year, $month, $day);
    }

    private static function date(int $year, int $month, int $day): CarbonImmutable
    {
        return CarbonImmutable::create($year, $month, $day, 0, 0, 0, LegalTime::TIMEZONE);
    }
}
