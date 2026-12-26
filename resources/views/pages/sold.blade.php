<x-app-layout description="Private islands that have recently been sold." title="{{ __('Sold islands') }}">
    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6"><h1 class="text-3xl sm:text-4xl">{{ __('Sold islands') }}</h1><p class="mt-2 text-sm text-navy/70">{{ __('Listings the host marked as sold. Prices are not shown.') }}</p>
        <ul class="mt-6 divide-y divide-navy/10">@foreach ($islands as $i)<li class="py-3"><p class="font-semibold">{{ $i->getTranslation('title', 'en') }}</p><p class="text-sm text-navy/70">{{ implode(' · ', array_filter([$i->country?->name, $i->area_ha ? (float) $i->area_ha.' ha' : null])) }}</p></li>@endforeach</ul></div>
</x-app-layout>
