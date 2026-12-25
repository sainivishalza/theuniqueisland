<?php

namespace App\Support;

use App\Models\Deal;
use App\Models\Enquiry;
use App\Models\MailMessage;
use Illuminate\Support\Str;

/**
 * How ready a buyer is, from what the buyer wrote and what is ticked on their deal checklist; never from guesses about who they are.
 *
 * Interface: `forText(text, checklist) -> {score, signals}` and `refresh(deal)`, which saves the score with the buyer's own words that showed each signal.
 * Points: proof of funds or a cash purchase (3), a stated budget (2), a timeline (2), a financing plan (1), a lawyer appointed (1), a visit done (1).
 * Our own text quoted in their replies (lines starting with ">" and anything after "On ... wrote:") is left out, so it is never counted as theirs.
 */
class BuyerScore
{
    public const HOT = 6;

    public const WARM = 3;

    /** signal => [label, points, pattern] */
    private const SIGNALS = [
        'funds' => ['Proof of funds', 3, '/\b(proof of funds|bank statement|funds are (ready|available|in place)|cash (buyer|purchase|offer)|pay (in )?cash|liquid funds)\b/i'],
        'budget' => ['Budget', 2, '/\b(budget|up to|spend|afford|price range)\b[^.\n]{0,40}?\d|(?:[$€£₱]|\b(?:usd|eur|gbp|php|aud|cad)\b)\s?\d[\d,.]*\s?(?:k|m|million)?\b/iu'],
        'timeline' => ['Timeline', 2, '/\b(within (a|one|two|three|four|six|\d+) (weeks?|months?)|this (year|month|quarter|summer|winter)|next (week|month|year|spring|summer)|by (january|february|march|april|may|june|july|august|september|october|november|december|20\d\d)|asap|as soon as possible|ready to (buy|move|proceed))\b/i'],
        'financing' => ['Financing plan', 1, '/\b(mortgage|financ\w*|loan|pre-?approved)\b/i'],
    ];

    /** @return array{score: int, signals: array<string, string>} */
    public function forText(string $text, array $checklist = []): array
    {
        $text = self::ownWords($text);
        // The deal saves the ticked items as a list of keys (["funds", "lawyer"]); a map of key => true is read the same way.
        $checklist = array_is_list($checklist) ? array_fill_keys(array_filter($checklist, 'is_string'), true) : $checklist;
        $signals = [];
        $score = 0;
        foreach (self::SIGNALS as $key => [$label, $points, $pattern]) {
            if (preg_match($pattern, $text, $m, PREG_OFFSET_CAPTURE)) {
                $signals[$key] = $label.': "'.self::around($text, $m[0][1], strlen($m[0][0])).'"';
                $score += $points;
            }
        }
        if (! isset($signals['funds']) && ($checklist['funds'] ?? false)) {
            $signals['funds'] = 'Proof of funds: ticked on the buyer checklist';
            $score += 3;
        }
        foreach (['lawyer' => 'Lawyer appointed', 'visit' => 'Island visited or walkthrough done'] as $key => $label) {
            if ($checklist[$key] ?? false) {
                $signals[$key] = $label.': ticked on the buyer checklist';
                $score++;
            }
        }

        return ['score' => min($score, 255), 'signals' => $signals];
    }

    public function refresh(Deal $deal): Deal
    {
        $texts = [];
        if ($deal->enquiry_id && ($enquiry = Enquiry::find($deal->enquiry_id))) {
            $texts[] = (string) $enquiry->message;
        }
        if ($deal->buyer_email) {
            $texts = [...$texts, ...MailMessage::where('direction', 'in')->where('is_spam', false)->whereRaw('lower(email) = ?', [Str::lower($deal->buyer_email)])
                ->latest('id')->limit(20)->pluck('body')->map(fn ($b) => self::ownWords((string) $b))->all()];
        }
        $result = $this->forText(implode("\n\n", $texts), (array) ($deal->checklist ?? []));
        if (isset($enquiry)) {
            $result = self::withFormAnswers($result, $enquiry);
        }
        $deal->update(['buyer_score' => $result['score'], 'buyer_signals' => $result['signals'], 'scored_at' => now()]);

        return $deal;
    }

    /**
     * Adds what the buyer chose on the enquiry form, when their own words did not already show it.
     *
     * @param  array{score: int, signals: array<string, string>}  $result
     * @return array{score: int, signals: array<string, string>}
     */
    public static function withFormAnswers(array $result, Enquiry $enquiry): array
    {
        $answers = [
            'budget' => [$enquiry->budget_band ? 'Budget: '.Enquiry::BUDGETS[$enquiry->budget_band].' (on the enquiry form)' : null, 2],
            'timeline' => [$enquiry->buyer_timeline && $enquiry->buyer_timeline !== 'later' ? 'Timeline: '.Deal::TIMELINES[$enquiry->buyer_timeline].' (on the enquiry form)' : null, 2],
            'financing' => [$enquiry->funding === 'financing' ? 'Financing plan: said on the enquiry form' : null, 1],
            'funds' => [$enquiry->funding === 'cash' ? 'Paying cash: said on the enquiry form, not yet proven' : null, 2],
        ];
        foreach ($answers as $key => [$label, $points]) {
            if ($label && ! isset($result['signals'][$key])) {
                $result['signals'][$key] = $label;
                $result['score'] = min($result['score'] + $points, 255);
            }
        }

        return $result;
    }

    public static function label(?int $score): ?string
    {
        return $score === null ? null : ($score >= self::HOT ? 'Hot' : ($score >= self::WARM ? 'Warm' : 'Cold'));
    }

    /** The text without quoted earlier messages. */
    public static function ownWords(string $text): string
    {
        $text = preg_split('/^\s*(On .{4,200}wrote:|-{2,}\s*Original Message\s*-{2,})\s*$/mi', $text)[0] ?? '';

        return implode("\n", array_filter(preg_split('/\R/', $text), fn ($line) => ! str_starts_with(ltrim($line), '>')));
    }

    /** A few words either side of the match, cut on characters (never inside one). */
    private static function around(string $text, int $byteOffset, int $byteLength): string
    {
        $at = mb_strlen(substr($text, 0, $byteOffset));
        $length = mb_strlen(substr($text, $byteOffset, $byteLength));

        return trim((string) preg_replace('/\s+/', ' ', Str::limit(mb_substr($text, max(0, $at - 25), $length + 50), 90)));
    }
}
