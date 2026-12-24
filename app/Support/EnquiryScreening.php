<?php

namespace App\Support;

/**
 * Scores an enquiry message for the patterns scammers use, so suspicious ones are held for an admin instead of reaching a host.
 *
 * Interface: `score(message) -> array{score: int, reasons: string[]}`; `flagged(message) -> bool` (score at or above THRESHOLD).
 * It is a screen, not a verdict: a held enquiry is reviewed and can be released to the host in one click.
 */
class EnquiryScreening
{
    public const THRESHOLD = 3;

    /** Payment methods that no genuine buyer needs in a first message: each one alone is enough to hold it. */
    private const PAYMENT_PHRASES = ['western union', 'moneygram', 'gift card', 'bitcoin', 'usdt', 'wire transfer', 'send me money', 'advance fee', 'processing fee'];

    /** Adverts that are never a buyer or broker: SEO, web design and money offers. Each one alone holds a message. */
    private const ADVERT_PHRASES = ['guest post', 'backlink', 'seo services', 'rank your website', 'first page of google', 'web design services', 'crypto investment', 'loan offer', 'investment opportunity', 'casino', 'forex signals'];

    /** Weaker signals: they add up, but one alone does not hold a message. */
    private const SOFT_PHRASES = ['telegram', 'whatsapp me', 'click here', 'act now', 'urgent'];

    /** @return array{score: int, reasons: array<int, string>} */
    public function score(string $message): array
    {
        $text = mb_strtolower($message);
        $score = 0;
        $reasons = [];

        foreach (self::PAYMENT_PHRASES as $phrase) {
            if (str_contains($text, $phrase)) {
                $score += 3;
                $reasons[] = "mentions \"{$phrase}\"";
            }
        }

        foreach (self::ADVERT_PHRASES as $phrase) {
            if (str_contains($text, $phrase)) {
                $score += 3;
                $reasons[] = "reads as an advert (\"{$phrase}\")";
            }
        }

        foreach (self::SOFT_PHRASES as $phrase) {
            if (str_contains($text, $phrase)) {
                $score += 1;
                $reasons[] = "contains \"{$phrase}\"";
            }
        }

        $links = preg_match_all('#https?://|www\.#i', $text);
        if ($links > 0) {
            $score += $links >= 3 ? 3 : 1;
            $reasons[] = "{$links} link(s)";
        }

        return ['score' => $score, 'reasons' => $reasons];
    }

    public function flagged(string $message): bool
    {
        return $this->score($message)['score'] >= self::THRESHOLD;
    }
}
