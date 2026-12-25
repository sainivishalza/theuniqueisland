<?php

namespace App\Support;

/** The free "How to buy a private island" guide: the same sections are shown online and printed to PDF. */
class BuyerGuide
{
    /** @return array<string, array<int, string>> */
    public static function sections(): array
    {
        return [
            'Before you look' => [
                'Decide what the island is for: a home, holidays, a resort, or an investment. It changes which islands make sense.',
                'Set a budget that includes buying costs (transfer tax, lawyer, survey) and the first years of running costs.',
                'Check whether foreigners may own land in the country, or whether buyers use a local company or a long lease.',
            ],
            'Choosing an island' => [
                'Ask how the island is reached in every season: boat, seaplane, helicopter or road, and how long it takes.',
                'Ask about fresh water, power, sewage and phone or internet signal, and what it costs to add them.',
                'Ask what may be built, how close to the shore, and which permits are needed.',
                'Look at storm, flood and erosion history and talk to people who live nearby.',
            ],
            'Checking the seller and the title' => [
                'Ask for the title document and check the owner named on it matches the seller or the seller\'s company.',
                'Have an independent local lawyer search the land registry for the title, debts, liens and disputes.',
                'Have a licensed surveyor confirm the boundaries and the area.',
                'Never pay a deposit or fee to anyone before your lawyer has checked the title.',
            ],
            'Making an offer and closing' => [
                'Make your offer in writing, subject to your lawyer\'s checks and survey.',
                'Pay only into an escrow or client account that your own lawyer controls.',
                'Your lawyer registers the transfer in your name; ask for a copy of the new title.',
            ],
            'After you buy' => [
                'Plan who looks after the island while you are away: a caretaker, a boat, insurance and maintenance.',
                'Keep every permit and tax receipt; you will need them when you sell or build.',
            ],
        ];
    }

    public static function pdf(): string
    {
        $latin = fn (string $text) => (string) iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $text);
        $pdf = new \FPDF;
        $pdf->AddPage();
        $pdf->SetFont('Helvetica', 'B', 18);
        $pdf->Cell(0, 12, $latin('How to buy a private island'), 0, 1);
        $pdf->SetFont('Helvetica', '', 10);
        $pdf->MultiCell(0, 5, $latin('A free guide from The Unique Island, '.config('app.url').'. General information only, not legal or tax advice: your own lawyer confirms the rules for each purchase.'));
        foreach (self::sections() as $heading => $points) {
            $pdf->Ln(4);
            $pdf->SetFont('Helvetica', 'B', 13);
            $pdf->Cell(0, 8, $latin($heading), 0, 1);
            $pdf->SetFont('Helvetica', '', 11);
            foreach ($points as $point) {
                $pdf->MultiCell(0, 6, $latin('- '.$point));
                $pdf->Ln(1);
            }
        }

        return $pdf->Output('S');
    }
}
