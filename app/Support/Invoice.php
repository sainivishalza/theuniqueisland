<?php

namespace App\Support;

use App\Models\Deal;
use App\Settings\SiteSettings;

/** The commission invoice for a closed deal. It asks for no bank details: those are given to the payer directly. */
class Invoice
{
    public static function pdf(Deal $deal): string
    {
        $latin = fn (string $text) => (string) iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $text);
        $site = app(SiteSettings::class);
        $pdf = new \FPDF;
        $pdf->AddPage();
        $pdf->SetFont('Helvetica', 'B', 18);
        $pdf->Cell(0, 10, $latin('Commission invoice INV-'.str_pad((string) $deal->id, 5, '0', STR_PAD_LEFT)), 0, 1);
        $pdf->SetFont('Helvetica', '', 11);
        foreach ([
            $site->site_name.' | '.$site->contact_email,
            'Date: '.now()->format('j F Y'),
            'To: '.($deal->host?->display_name ?? 'Seller'),
            '',
            'Island: '.($deal->island?->getTranslation('title', 'en') ?? 'not recorded'),
            'Buyer introduced: '.$deal->buyer_name,
            'Value: '.$deal->currency.' '.number_format((float) $deal->sale_value, 2),
            'Commission rate: '.rtrim(rtrim((string) $deal->commission_percent, '0'), '.').' %',
            '',
            'Amount due: '.$deal->currency.' '.number_format((float) $deal->commission_amount, 2),
            'Payment details are sent separately. Please quote the invoice number.',
        ] as $line) {
            $line === '' ? $pdf->Ln(5) : $pdf->MultiCell(0, 7, $latin($line));
        }

        return $pdf->Output('S');
    }
}
