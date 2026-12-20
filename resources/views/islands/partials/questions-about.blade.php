@php
    $name = $island->getTranslation('title', 'en');
    $country = \Locale::getDisplayRegion('-'.$island->country_code, app()->getLocale()) ?: $island->country?->name;
    $price = $island->sale_price ? $island->sale_currency.' '.number_format((float) $island->sale_price) : null;
    $faq = array_values(array_filter([
        [__('Can a foreigner buy :island?', ['island' => $name]), __('Rules for foreign buyers in :country differ. See our guide, and ask an independent local lawyer before you pay anything.', ['country' => $country])],
        $island->area_ha > 0 ? [__('How big is :island?', ['island' => $name]), __('About :area hectares.', ['area' => rtrim(rtrim(number_format((float) $island->area_ha, 2), '0'), '.')])] : null,
        $price ? [__('What is the asking price of :island?', ['island' => $name]), __('The asking price is :price. It can change, so confirm it with the seller.', ['price' => $price])] : null,
        $island->nearest_airport ? [__('How do you get to :island?', ['island' => $name]), __('The nearest airport with scheduled flights is :airport. The last part is by boat or small aircraft.', ['airport' => $island->nearest_airport])] : null,
    ]));
@endphp
<section class="mt-8"><h2 class="text-2xl font-semibold">{{ __('Common questions') }}</h2><div class="gold-rule my-3"></div>
    @foreach ($faq as [$question, $answer])<details class="border-b border-navy/10 py-2"><summary class="cursor-pointer font-medium">{{ $question }}</summary><p class="mt-2 text-sm">{{ $answer }}</p></details>@endforeach
    <p class="mt-3 text-sm"><a class="underline" href="{{ route('countries.show', strtolower($island->country_code)) }}">{{ __('Can foreigners buy an island?') }}</a></p>
</section>
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn ($q) => ['@type' => 'Question', 'name' => $q[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $q[1]]], $faq)], JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
