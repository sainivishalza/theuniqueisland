<?php

namespace App\Exports;

use App\Models\Island;
use App\Support\IslandImporter;
use App\Support\SpreadsheetSafe;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/** Same columns as the import template, plus slug and status, so an export can be edited and re-imported (as new drafts). */
class IslandsExport implements FromQuery, WithHeadings, WithMapping
{
    public function __construct(private ?Builder $query = null) {}

    public function query(): Builder
    {
        return ($this->query ?? Island::query())->orderBy('id');
    }

    /** @return array<int, string> */
    public function headings(): array
    {
        return [...IslandImporter::COLUMNS, 'slug', 'status', 'is_demo'];
    }

    /** @param Island $island @return array<int, mixed> */
    public function map($island): array
    {
        return SpreadsheetSafe::row([
            $island->getTranslation('title', 'en'), $island->country_code, $island->listing_type, $island->region, $island->lat, $island->lng, $island->area_ha,
            $island->island_type, $island->ownership_type, $island->sale_price, $island->sale_currency, $island->rent_price_night, $island->rent_currency,
            $island->getTranslation('description', 'en'), $island->source_url, $island->slug, $island->status, $island->is_demo ? 'yes' : 'no',
        ]);
    }
}
