<?php

namespace App\Support;

use App\Models\Enquiry;

/**
 * Helps a host decide whom to answer first. A signal for sorting, not a judgement of the person.
 * Interface: `score(enquiry) -> int`, `label(enquiry) -> 'strong'|'normal'|'low'`.
 * Points: signed in (+2), phone number (+1), a detailed message (+1), words about visiting, price, title or financing (+1), an offer (+2), rental dates (+1),
 * and from the optional form answers: buying within six months (+1), paying cash (+1).
 */
class LeadScore
{
    public const STRONG = 4;

    public const NORMAL = 2;

    public function score(Enquiry $enquiry): int
    {
        return ($enquiry->user_id ? 2 : 0)
            + (filled($enquiry->phone) ? 1 : 0)
            + (mb_strlen((string) $enquiry->message) >= 120 ? 1 : 0)
            + (preg_match('/\b(visit|viewing|view the|price|budget|title|survey|lawyer|finance|financing|mortgage|deed|lease)\b/i', (string) $enquiry->message) ? 1 : 0)
            + ($enquiry->offer_amount ? 2 : 0)
            + ($enquiry->check_in ? 1 : 0)
            + (in_array($enquiry->buyer_timeline, ['3m', '6m'], true) ? 1 : 0)
            + ($enquiry->funding === 'cash' ? 1 : 0);
    }

    public function label(Enquiry $enquiry): string
    {
        $score = $this->score($enquiry);

        return $score >= self::STRONG ? 'strong' : ($score >= self::NORMAL ? 'normal' : 'low');
    }
}
