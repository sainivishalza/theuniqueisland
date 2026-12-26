@php
    $prices = \App\Support\Seo\PriceFacts::asking($country->code)->pluck('usd');
    $live = \App\Models\Island::live()->where('is_private', false)->where('country_code', $country->code)->get(['listing_type']);
    $questions = [
        [__('How many private islands are listed in :country?', ['country' => $country->name]),
            __(':count listed now: :sale for sale, :rent to rent.', ['count' => $live->count(), 'sale' => $live->whereIn('listing_type', ['sale', 'both'])->count(), 'rent' => $live->whereIn('listing_type', ['rent', 'both'])->count()])],
        [__('What do islands there cost?'), $prices->isEmpty() ? __('Prices are given on request.')
            : __('Asking prices run from :low to :high. These are asking prices, not sale prices.', ['low' => \App\Support\Currency::format($prices->min(), 'USD'), 'high' => \App\Support\Currency::format($prices->max(), 'USD')])],
        [__('Can foreigners buy an island?'), __('It depends on the country and the title. Ask an independent local lawyer before you pay anything.')],
    ];
    $faqSchema = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn ($q) => ['@type' => 'Question', 'name' => $q[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $q[1]]], $questions)];
@endphp
<section class="mt-10 max-w-3xl" data-country-questions>
    <h2 class="text-2xl font-semibold">{{ __('Questions about islands in :country', ['country' => $country->name]) }}</h2><div class="gold-rule my-3"></div>
    @foreach ($questions as [$question, $answer])
        <details class="border-b border-navy/10 text-sm"><summary class="cursor-pointer py-3.5 font-semibold">{{ $question }}</summary><p class="pb-4 text-navy/80">{{ $answer }}</p></details>
    @endforeach
    <p class="mt-4 flex flex-wrap gap-4 text-sm"><a class="inline-flex min-h-11 items-center underline" href="{{ route('island-prices') }}">{{ __('What does a private island cost?') }}</a><a class="inline-flex min-h-11 items-center underline" href="{{ route('due-diligence') }}">{{ __('Buyer checklist') }}</a></p>
</section>
<script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
