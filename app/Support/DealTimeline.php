<?php

namespace App\Support;

use App\Models\Deal;
use App\Settings\SiteSettings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

/** The dated record of one deal, as evidence of who introduced whom and when. */
class DealTimeline
{
    /** @return Collection<int, array{at: Carbon, what: string}> */
    public static function events(Deal $deal): Collection
    {
        $deal->loadMissing('enquiry', 'offers', 'messages', 'island', 'host');
        $events = collect();
        $add = fn ($at, string $what) => $at ? $events->push(['at' => $at, 'what' => $what]) : null;

        $add($deal->enquiry?->created_at, 'Enquiry received from '.$deal->buyer_name.': '.Str::limit((string) $deal->enquiry?->message, 300));
        $add($deal->created_at, 'Deal opened');
        $add($deal->introduced_at, 'Introduction slip sent to '.($deal->host?->display_name ?? 'the seller'));
        foreach ($deal->offers as $offer) {
            $add($offer->created_at, ($offer->by === 'seller' ? 'Seller countered ' : 'Buyer offered ').$offer->currency.' '.number_format((float) $offer->amount));
        }
        foreach ($deal->messages as $message) {
            $add($message->created_at, 'Message: '.Str::limit((string) $message->body, 300));
        }
        foreach (Activity::forSubject($deal)->get() as $activity) {
            $changes = collect((array) data_get($activity->attribute_changes ?? $activity->properties, 'attributes'))->map(fn ($value, $key) => $key.' = '.(is_scalar($value) ? $value : json_encode($value)))->implode(', ');
            if ($changes !== '') {
                $add($activity->created_at, 'Changed: '.$changes);
            }
        }
        $add($deal->broker_answered_at, 'Broker answered: '.$deal->broker_answer);
        $add($deal->buyer_answered_at, 'Buyer answered: '.$deal->buyer_answer);

        return $events->sortBy('at')->values();
    }

    public static function pdf(Deal $deal): string
    {
        $latin = fn (string $text) => (string) iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $text);
        $site = app(SiteSettings::class);
        $pdf = new \FPDF;
        $pdf->AddPage();
        $pdf->SetFont('Helvetica', 'B', 16);
        $pdf->Cell(0, 10, $latin('Record of deal '.$deal->id), 0, 1);
        $pdf->SetFont('Helvetica', '', 11);
        foreach ([$site->site_name.' | '.$site->contact_email, 'Island: '.($deal->island?->getTranslation('title', 'en') ?? 'not recorded'), 'Seller: '.($deal->host?->display_name ?? 'not recorded'), 'Buyer: '.$deal->buyer_name, 'Printed: '.now()->format('j F Y H:i').' UTC'] as $line) {
            $pdf->MultiCell(0, 7, $latin($line));
        }
        $pdf->Ln(5);
        foreach (self::events($deal) as $event) {
            $pdf->MultiCell(0, 6, $latin($event['at']->format('j M Y H:i').'  '.$event['what']));
            $pdf->Ln(1);
        }

        return $pdf->Output('S');
    }
}
