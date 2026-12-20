<?php

namespace App\Support;

use App\Models\Country;
use App\Models\Island;
use App\Settings\SiteSettings;
use Illuminate\Support\Str;

/** A printable list of one country's live islands, with a picture, the key facts and the link to each. */
class Catalogue
{
    public const LIMIT = 60;

    public static function pdf(Country $country): string
    {
        return self::render('Private islands in '.$country->name, Island::live()->where('country_code', $country->code)->where('is_private', false)->with('media')->orderBy('sale_price')->limit(self::LIMIT)->get());
    }

    /** @param iterable<int, Island> $islands */
    public static function render(string $heading, iterable $islands): string
    {
        $latin = fn (?string $text) => (string) iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', (string) $text);
        $site = app(SiteSettings::class);
        $pdf = new \FPDF;
        $pdf->SetAutoPageBreak(false);
        $pdf->AddPage();
        $pdf->SetFont('Helvetica', 'B', 18);
        $pdf->Cell(0, 10, $latin($heading), 0, 1);
        $pdf->SetFont('Helvetica', '', 10);
        $pdf->Cell(0, 6, $latin($site->site_name.' | '.$site->contact_email.' | '.now()->format('j F Y')), 0, 1);
        $pdf->MultiCell(0, 5, $latin('Asking prices and details can change. Check title and availability with an independent lawyer. Never pay a deposit before verifying title.'));
        $temporary = [];

        foreach ($islands as $island) {
            if ($pdf->GetY() > 245) {
                $pdf->AddPage();
            }
            $top = $pdf->GetY() + 4;
            $photo = $island->getFirstMedia('photos')?->getPath('thumb');
            // The PDF library cannot read WebP, so the small photo is turned into a JPEG first.
            if ($photo && is_file($photo) && ($image = @imagecreatefromstring((string) file_get_contents($photo)))) {
                imagejpeg($image, $temporary[] = $jpg = tempnam(sys_get_temp_dir(), 'cat').'.jpg', 80);
                $pdf->Image($jpg, 10, $top, 42, 28);
            }
            $pdf->SetXY(56, $top);
            $pdf->SetFont('Helvetica', 'B', 12);
            $pdf->Cell(0, 6, $latin(Str::limit($island->getTranslation('title', 'en'), 70)), 0, 2);
            $pdf->SetFont('Helvetica', '', 10);
            $price = $island->sale_price ? $island->sale_currency.' '.number_format((float) $island->sale_price) : 'Price on request';
            $pdf->Cell(0, 5, $latin(implode(' | ', array_filter([Str::limit((string) $island->region, 60), Area::format($island->area_ha)]))), 0, 2);
            $pdf->Cell(0, 5, $latin($price), 0, 2);
            $pdf->Cell(0, 5, $latin(route('islands.show', $island->slug)), 0, 2, '', false, route('islands.show', $island->slug));
            $pdf->SetXY(10, $top + 30);
        }
        $out = $pdf->Output('S');
        array_map(fn (string $file) => @unlink($file), $temporary);

        return $out;
    }
}
