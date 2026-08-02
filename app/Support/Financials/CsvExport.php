<?php

namespace App\Support\Financials;

/**
 * The two traps that turn a CSV into either a booby trap or gibberish when
 * opened in Excel.
 */
final class CsvExport
{
    public const SEPARATOR = ';';

    /**
     * A cell whose value starts with '=', '+', '-' or '@' is read by Excel as
     * a formula, not text — a lançamento description like "=cmd|'/c calc'!A1"
     * would execute when the file opens. Prefixing with a single quote forces
     * spreadsheet software to treat it as literal text.
     */
    public static function safeCell(string|int|float|null $value): string
    {
        $value = (string) $value;

        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    /**
     * The UTF-8 BOM plus a ';' separator is what makes Excel on Windows (the
     * pt-BR default) detect the encoding and the column boundaries correctly
     * — without it, accents scramble and every field lands in one column,
     * because Excel's locale-aware CSV reader expects ';' where the decimal
     * separator is already a comma.
     */
    public static function bom(): string
    {
        return "\u{FEFF}";
    }

    /**
     * @param  list<string>  $fields
     */
    public static function line(array $fields): string
    {
        return implode(self::SEPARATOR, array_map(self::safeCell(...), $fields))."\r\n";
    }
}
