<?php

namespace App\Support;

use App\Models\Host;
use App\Settings\SiteSettings;
use Illuminate\Support\Facades\Storage;

/** The commission agreement for one broker: the same lines are shown online and printed to PDF. */
class Agreement
{
    /** @return array<int, string> */
    public static function lines(Host $host): array
    {
        $percent = fn (?string $value) => rtrim(rtrim((string) $value, '0'), '.') ?: '0';
        $text = strtr(app(SiteSettings::class)->agreement_terms, ['{company}' => $host->display_name, '{sale}' => $percent($host->commission_percent), '{rent}' => $percent($host->rent_commission_percent)]);

        return array_values(array_filter(array_map('trim', explode("\n", $text))));
    }

    public static function pdf(Host $host): string
    {
        $latin = fn (string $text) => (string) iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $text);
        $pdf = new \FPDF;
        $pdf->AddPage();
        $pdf->SetFont('Helvetica', 'B', 16);
        $pdf->Cell(0, 10, $latin('Commission agreement'), 0, 1);
        $pdf->SetFont('Helvetica', '', 11);
        foreach (self::lines($host) as $n => $line) {
            $pdf->MultiCell(0, 6, $latin(($n + 1).'. '.$line));
            $pdf->Ln(2);
        }
        $pdf->Ln(6);
        $pdf->MultiCell(0, 6, $latin($host->agreement_accepted_at
            ? 'Accepted online by '.$host->agreement_accepted_name.' for '.$host->display_name.' on '.$host->agreement_accepted_at->format('j F Y, H:i').' UTC.'
            : 'Not yet accepted.'));
        if ($host->agreement_accepted_at && $host->agreement_signature && Storage::disk('local')->exists($host->agreement_signature)) {
            $pdf->Image(Storage::disk('local')->path($host->agreement_signature), $pdf->GetX(), $pdf->GetY() + 3, 60);
        }

        return $pdf->Output('S');
    }
}
