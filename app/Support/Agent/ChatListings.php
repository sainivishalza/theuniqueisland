<?php

namespace App\Support\Agent;

use App\Models\Country;
use App\Models\Island;
use Illuminate\Support\Str;

/**
 * The live listings the chat may talk about when the visitor is not on an island page: those of the country they name,
 * or, when they name none, how many we have in each country. Demo listings are never included.
 *
 * Interface: `for(visitorTexts) -> {block, amounts}`; texts are the visitor's messages, newest first.
 */
class ChatListings
{
    private const MOST = 8;

    /**
     * @param  array<int, string>  $texts
     * @return array{block: string, amounts: array<int, float>}
     */
    public function for(array $texts): array
    {
        $countries = Country::whereHas('islands', fn ($q) => $q->live()->where('is_demo', false))->get();
        foreach ($texts as $text) {
            $named = $countries->first(fn (Country $country) => $this->names($country, $text));
            if ($named) {
                return $this->country($named, $texts[0]);
            }
        }

        $counts = $countries->map(fn (Country $c) => $this->english($c).': '.$c->islands()->live()->where('is_demo', false)->count())->sort()->implode('; ');

        return ['block' => $counts === '' ? '' : "<listings>\nLive listings per country: {$counts}\nAll of them are at /buy (for sale) and /rent (to rent).\n</listings>", 'amounts' => []];
    }

    /** @return array{block: string, amounts: array<int, float>} */
    private function country(Country $country, string $latest): array
    {
        $rent = (bool) preg_match('/\b(rent|rental|renting|per night|per week|holiday|stay)\b/i', $latest);
        $query = Island::live()->where('is_demo', false)->where('country_code', $country->code)
            ->whereIn('listing_type', $rent ? ['rent', 'both'] : ['sale', 'both']);
        $total = (clone $query)->count();
        $islands = $query->orderByDesc('is_featured')->orderByRaw($rent ? 'rent_price_night is null, rent_price_night' : 'sale_price is null, sale_price')->limit(self::MOST)->get();

        $amounts = [];
        $lines = $islands->map(function (Island $island) use ($rent, &$amounts): string {
            $amounts = [...$amounts, ...AgentContext::amounts($island)];
            $price = $rent
                ? ($island->rent_price_night > 0 ? $island->rent_currency.' '.number_format((float) $island->rent_price_night).' per night' : ($island->rent_price_week > 0 ? $island->rent_currency.' '.number_format((float) $island->rent_price_week).' per week' : 'price on request'))
                : ($island->sale_price > 0 ? $island->sale_currency.' '.number_format((float) $island->sale_price) : 'price on request');

            return '- '.Str::limit($island->getTranslation('title', 'en'), 80).($island->region ? ', '.$island->region : '').': '.$price
                .($island->area_ha > 0 ? ', '.rtrim(rtrim(number_format((float) $island->area_ha, 2, '.', ''), '0'), '.').' hectares' : '')
                .', page /island/'.$island->slug;
        })->implode("\n");

        $name = $this->english($country);
        $page = ($rent ? '/rent' : '/buy').'?country='.$country->code;
        $block = "<listings>\n{$name}: {$total} live listing(s) ".($rent ? 'to rent' : 'for sale').". All of them are at {$page}\n"
            .($total > self::MOST ? 'Only '.self::MOST." of them are shown here.\n" : '').$lines."\n</listings>";

        return ['block' => $block, 'amounts' => $amounts];
    }

    /** Whether the text names the country, in any of the site's languages. */
    public function names(Country $country, string $text): bool
    {
        $names = [$country->getRawOriginal('name'), $this->english($country)];
        foreach (config('app.supported_locales') as $locale) {
            $names[] = \Locale::getDisplayRegion('-'.$country->code, $locale);
        }

        return collect($names)->filter()->unique()->contains(function (string $name) use ($text): bool {
            // Chinese and Arabic have no spaces around names; elsewhere the name must stand as its own word.
            $pattern = preg_match('/\p{Han}|\p{Arabic}/u', $name) ? '/'.preg_quote($name, '/').'/u' : '/(?<!\p{L})'.preg_quote($name, '/').'(?!\p{L})/iu';

            return (bool) preg_match($pattern, $text);
        });
    }

    private function english(Country $country): string
    {
        return \Locale::getDisplayRegion('-'.$country->code, 'en') ?: (string) $country->getRawOriginal('name');
    }
}
