<?php

namespace App\Support;

/** Stops a spreadsheet from running text that a visitor or host typed: a cell starting like a formula gets a leading apostrophe. Numbers are untouched. */
class SpreadsheetSafe
{
    public static function cell(mixed $value): mixed
    {
        return is_string($value) && ! is_numeric($value) && preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
    }

    /** @param array<int|string, mixed> $row @return array<int|string, mixed> */
    public static function row(array $row): array
    {
        return array_map(self::cell(...), $row);
    }
}
