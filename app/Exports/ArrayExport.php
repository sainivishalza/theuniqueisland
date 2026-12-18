<?php

namespace App\Exports;

use App\Support\SpreadsheetSafe;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

/** Small helper for downloads such as the import template. */
class ArrayExport implements FromArray, WithHeadings
{
    /** @param array<int, string> $headings @param array<int, array<int, mixed>> $rows */
    public function __construct(private array $headings, private array $rows) {}

    public function array(): array
    {
        return array_map(SpreadsheetSafe::row(...), $this->rows);
    }

    public function headings(): array
    {
        return $this->headings;
    }
}
