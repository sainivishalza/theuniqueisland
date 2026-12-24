<?php

namespace App\Support\Agent;

use App\Models\Deal;

/**
 * Fixed rules around the AI, checked in code so no model can talk its way past them.
 *
 * Interface: `handOffReason(text, deal) -> ?string` before the model is asked (a person must answer instead);
 * `problems(reply, allowedAmounts) -> string[]` on what the model wrote (anything listed means a person checks it).
 * The wording checks are English; the model is also told to hand over anything like this in any language.
 */
class Guardrails
{
    /** Signs that a deal is getting close, or that money, terms or law are involved. */
    private const HANDOFF = [
        'talks about an offer or the price' => '/\b(make an offer|making an offer|my offer|our offer|an offer of|offer (you|of)|counter[- ]?offer|best price|lowest price|final price|negotiat\w*|discount|price reduction|reduce the price|lower the price|accept \w+ less)\b/i',
        'mentions a contract or signing' => '/\b(contract|letter of intent|LOI|SPA|purchase agreement|sale agreement|sign (the|a|it)|signed|signing|reservation agreement|memorandum of agreement)\b/i',
        'mentions paying or a deposit' => '/\b(deposit|down ?payment|escrow|wire|bank transfer|transfer the (money|funds)|payment|invoice|proof of funds)\b/i',
        'mentions commission or fees' => '/\b(commission|finder\'?s fee|fee split|referral fee)\b/i',
        'wants to arrange a visit' => '/\b(viewing|site visit|visit the island|come and see|inspect(ion)?|fly (out|over) to see)\b/i',
        'involves a lawyer or notary' => '/\b(lawyer|attorney|solicitor|notary|due diligence|power of attorney)\b/i',
        'is a complaint' => '/\b(complain\w*|scam(med)?|fraud|refund|police|court)\b/i',
    ];

    /** An amount of money: a currency sign or code next to a number, or a number with k, m or million. */
    private const AMOUNT = '/(?:[$€£₱]|\b(?:usd|eur|gbp|php|aud|cad|nzd|sgd|aed)\b)\s?\d[\d,.]*\s?(?:k|m|mn|million)?\b|\b\d[\d,.]*\s?(?:k|m|mn|million|usd|eur|gbp|dollars|euros|pounds|pesos)\b/iu';

    /**
     * Why a message should go straight to the owner without the AI, or null. A price question or a stated budget is not a reason:
     * the agent answers those with the price on the listing and keeps talking.
     */
    public function handOffReason(string $text, ?Deal $deal): ?string
    {
        if ($deal && in_array($deal->stage, ['offer', 'contract', 'closed'], true)) {
            return 'The deal is at the '.(Deal::STAGES[$deal->stage] ?? $deal->stage).' stage.';
        }
        foreach (self::HANDOFF as $reason => $pattern) {
            if (preg_match($pattern, $text)) {
                return 'The message '.$reason.'.';
            }
        }

        return null;
    }

    /**
     * @param  array<int, float>  $allowedAmounts  prices on the listing itself, which may be repeated
     * @return array<int, string>
     */
    public function problems(string $reply, array $allowedAmounts = []): array
    {
        $problems = [];
        if (trim($reply) === '') {
            return ['the reply is empty'];
        }
        if (preg_match('/\b(western union|moneygram|gift card|bitcoin|crypto|usdt|bank details|account number|iban|swift|send (us|me) (the )?(money|payment|funds)|pay (us|now|today)|wire (the|your))\b/i', $reply)) {
            $problems[] = 'it mentions a payment';
        }
        if (preg_match('/\b(guarantee\w*|we accept|accepted your offer|agreed price|price is agreed|reserved for you|reserve it for you|discount|commission|exclusive deal|clean title|no legal issues)\b/i', $reply)) {
            $problems[] = 'it makes a promise or talks terms';
        }
        preg_match_all(self::AMOUNT, $reply, $found);
        foreach ($found[0] as $amount) {
            $number = self::number($amount);
            if ($number !== null && ! in_array($number, array_map('floatval', $allowedAmounts), true)) {
                $problems[] = "it names an amount ({$amount}) that is not on the listing";
                break;
            }
        }
        $own = strtolower((string) config('mail.from.address'));
        if (preg_match_all('/[\w.+-]+@[\w-]+(\.[\w-]+)+/', $reply, $emails) && collect($emails[0])->contains(fn ($e) => strtolower($e) !== $own)) {
            $problems[] = 'it contains an email address';
        }
        if (preg_match_all('/\+?\d[\d\s().-]{7,}\d/', (string) preg_replace(self::AMOUNT, '', $reply), $runs) && collect($runs[0])->contains(fn ($r) => preg_match_all('/\d/', $r) >= 9)) {
            $problems[] = 'it contains a phone number';
        }
        $site = parse_url((string) config('app.url'), PHP_URL_HOST);
        preg_match_all('#https?://([^/\s]+)#i', $reply, $links);
        foreach ($links[1] as $host) {
            if (strcasecmp(preg_replace('/^www\./i', '', $host), preg_replace('/^www\./i', '', (string) $site)) !== 0) {
                $problems[] = 'it links to another site';
                break;
            }
        }

        return $problems;
    }

    /** "USD 1,500,000", "$1.5m" and "2 million" as plain numbers; null when it cannot tell. */
    public static function number(string $amount): ?float
    {
        if (! preg_match('/(\d[\d,.]*)\s?(k|m|mn|million)?/i', $amount, $m)) {
            return null;
        }
        $digits = str_contains($m[1], ',') && ! preg_match('/,\d{1,2}$/', $m[1]) ? str_replace(',', '', $m[1]) : str_replace(',', '.', $m[1]);
        $value = (float) rtrim($digits, '.');
        $unit = strtolower($m[2] ?? '');

        return $value * ($unit === 'k' ? 1000 : (in_array($unit, ['m', 'mn', 'million'], true) ? 1000000 : 1));
    }
}
