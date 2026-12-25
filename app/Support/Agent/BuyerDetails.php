<?php

namespace App\Support\Agent;

use App\Models\Country;
use Illuminate\Support\Str;

/** What a buyer said in chat about where, how much and whether to buy or rent. Read with fixed rules, not by the AI. */
class BuyerDetails
{
    private const NUMBER = '\d[\d,.]*(?:\s?(?:k|m|million|thousand|lakh|crore)\b)?';

    public function __construct(private ChatListings $listings) {}

    /**
     * The newest message that says something wins, for each detail on its own.
     *
     * @param  iterable<int, string>  $texts  the person's own messages, newest first
     * @return array{buyer_country: ?string, buyer_budget: ?string, buyer_wants: ?string}
     */
    public function read(iterable $texts): array
    {
        $found = ['buyer_country' => null, 'buyer_budget' => null, 'buyer_wants' => null];
        $countries = Country::all();
        foreach ($texts as $text) {
            // Links would otherwise be read as words.
            $text = (string) preg_replace('/https:\/\/\S+/', '', (string) $text);
            $found['buyer_country'] ??= $countries->first(fn (Country $country) => $this->listings->names($country, $text))?->code;
            $found['buyer_budget'] ??= $this->budget($text);
            $found['buyer_wants'] ??= $this->wants($text);
        }

        return $found;
    }

    private function budget(string $text): ?string
    {
        $money = '(?:(?:US\$|\$|€|£|₱|₹|\b(?:USD|EUR|GBP|PHP|INR|AED|AUD))\s?'.self::NUMBER.'|\b'.self::NUMBER.'\s?(?:USD|EUR|GBP|PHP|INR|AED|AUD|dollars|euros|pesos)\b)';
        $cue = preg_match('/\b(budget|afford|spend|up to|under|max(imum)?|around)\b/i', $text);
        // An amount counts when they speak of a budget, or when the message is little more than the amount.
        if ($cue && preg_match('/'.$money.'/iu', $text, $m)) {
            return Str::limit(trim($m[0], ' .,'), 40, '');
        }
        if (preg_match('/\bbudget\b\D{0,20}?('.self::NUMBER.')/iu', $text, $m)) {
            return Str::limit(trim($m[1], ' .,'), 40, '');
        }

        return mb_strlen(trim($text)) <= 30 && preg_match('/'.$money.'/iu', $text, $m) ? Str::limit(trim($m[0], ' .,'), 40, '') : null;
    }

    private function wants(string $text): ?string
    {
        $rent = preg_match('/\b(rent|rental|renting)\b/i', $text);
        $buy = preg_match('/\b(buy|buying|purchase|purchasing)\b/i', $text);

        return ($rent xor $buy) ? ($rent ? 'rent' : 'buy') : null;
    }
}
