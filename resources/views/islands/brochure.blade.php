<x-app-layout :title="'Brochure: '.$island->getTranslation('title', 'en')">
    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
        <p class="no-print text-sm"><a class="underline" href="{{ route('islands.show', $island->slug) }}">{{ __('Back to the listing') }}</a></p>
        <h1 class="mt-3 text-3xl sm:text-4xl">{{ $island->getTranslation('title', 'en') }}</h1>
        <p class="mt-1">{{ implode(', ', array_filter([$island->region, $island->country?->name])) }}@if ($island->is_demo) · {{ __('Demo listing') }} @endif</p>
        <div class="mt-6 grid grid-cols-2 gap-3">@foreach ($island->getMedia('photos')->take(4) as $photo)<img src="{{ $photo->getAvailableUrl(['card']) }}" alt="" class="aspect-[4/3] w-full rounded-lg object-cover">@endforeach</div>
        <dl class="mt-6 grid gap-3 text-sm sm:grid-cols-2">@foreach (array_filter([
            __('Size') => $island->area_ha ? (float) $island->area_ha.' ha' : null,
            __('Ownership') => $island->ownership_type ? (\App\Support\IslandVocab::OWNERSHIP_TYPES[$island->ownership_type] ?? $island->ownership_type) : null,
            __('Asking price') => $island->sale_price ? $island->sale_currency.' '.number_format((float) $island->sale_price) : null,
            __('Rent per night') => $island->rent_price_night ? $island->rent_currency.' '.number_format((float) $island->rent_price_night) : null,
            __('Bedrooms') => $island->bedrooms, __('Guests') => $island->max_guests,
            __('Rent first, buy later') => $island->rent_to_buy ? __('The host is open to it') : null,
        ]) as $label => $value)<div><dt class="text-navy/70">{{ $label }}</dt><dd class="font-semibold">{{ $value }}</dd></div>@endforeach</dl>
        <p class="mt-6 whitespace-pre-line text-sm">{{ strip_tags($island->getTranslation('description', 'en')) }}</p>
        <p class="mt-6 text-xs">{{ __('As stated by the host on :date. Never pay a deposit before verifying title.', ['date' => now()->translatedFormat('j M Y')]) }} {{ route('islands.show', $island->slug) }}</p>
        <button type="button" class="no-print btn-primary mt-6" onclick="window.print()">{{ __('Print or save as PDF') }}</button>
    </div>
</x-app-layout>
