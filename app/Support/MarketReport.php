<?php

namespace App\Support;

use App\Models\Island;
use App\Models\IslandPriceChange;
use Illuminate\Support\Carbon;

/** The monthly island market report: what is listed, what is new, where prices sit and what changed. Built from this site's own listings only. */
class MarketReport
{
    /** @return array{month: Carbon, live: int, new: int, sold: int, drops: int, countries: array<int, array{country: string, count: int, median: float}>} */
    public static function build(?Carbon $month = null): array
    {
        $month = ($month ?? now())->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth();
        $live = Island::live()->where('is_demo', false)->with('country')->get();
        $countries = $live->filter(fn (Island $i) => (float) $i->sale_price > 0)
            ->groupBy('country_code')
            ->filter(fn ($group) => $group->count() >= 3)
            ->map(function ($group) {
                $usd = $group->map(fn (Island $i) => Currency::convert((float) $i->sale_price, $i->sale_currency ?: 'USD', 'USD'))->sort()->values();

                return ['country' => (string) ($group->first()->country?->name ?? $group->first()->country_code), 'count' => $group->count(), 'median' => (float) $usd[intdiv($usd->count(), 2)]];
            })->sortByDesc('count')->values()->all();

        return [
            'month' => $month,
            'live' => $live->count(),
            'new' => $live->whereBetween('published_at', [$month, $end])->count(),
            'sold' => Island::where('status', 'sold')->whereBetween('updated_at', [$month, $end])->count(),
            'drops' => IslandPriceChange::whereBetween('created_at', [$month, $end])->whereColumn('new_price', '<', 'old_price')->count(),
            'countries' => $countries,
        ];
    }

    /** @param array{month: Carbon, live: int, new: int, sold: int, drops: int, countries: array<int, array{country: string, count: int, median: float}>} $report */
    public static function pdf(array $report): string
    {
        $latin = fn (string $text) => (string) iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $text);
        $pdf = new \FPDF;
        $pdf->AddPage();
        $pdf->SetFont('Helvetica', 'B', 18);
        $pdf->Cell(0, 12, $latin('Private island market report, '.$report['month']->format('F Y')), 0, 1);
        $pdf->SetFont('Helvetica', '', 11);
        $pdf->MultiCell(0, 6, $latin('From the listings on The Unique Island ('.config('app.url').'). Asking prices, not sale prices, turned into US dollars.'));
        $pdf->Ln(3);
        foreach (['Live listings' => $report['live'], 'New this month' => $report['new'], 'Sold this month' => $report['sold'], 'Price drops this month' => $report['drops']] as $label => $value) {
            $pdf->Cell(70, 7, $latin($label));
            $pdf->Cell(0, 7, (string) $value, 0, 1);
        }
        $pdf->Ln(4);
        $pdf->SetFont('Helvetica', 'B', 12);
        $pdf->Cell(90, 8, $latin('Country'));
        $pdf->Cell(30, 8, $latin('Listings'));
        $pdf->Cell(0, 8, $latin('Median asking price'), 0, 1);
        $pdf->SetFont('Helvetica', '', 11);
        foreach ($report['countries'] as $row) {
            $pdf->Cell(90, 7, $latin($row['country']));
            $pdf->Cell(30, 7, (string) $row['count']);
            $pdf->Cell(0, 7, 'USD '.number_format($row['median']), 0, 1);
        }

        return $pdf->Output('S');
    }
}
