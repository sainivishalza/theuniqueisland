<x-app-layout title="{{ __('Price changes') }}" description="{{ __('Asking prices that hosts changed in the last six months.') }}">
    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6"><h1 class="text-3xl sm:text-4xl">{{ __('Price changes') }}</h1>
        <p class="mt-2 text-sm text-navy/70">{{ __('Asking prices that hosts changed in the last six months.') }}</p>
        <ul class="mt-6 divide-y divide-navy/10">@forelse ($changes as $c)<li class="flex flex-wrap items-center justify-between gap-2 py-3">
            <div><a class="inline-flex min-h-11 items-center font-semibold underline" href="{{ route('islands.show', $c->island->slug) }}">{{ $c->island->getTranslation('title', app()->getLocale()) }}</a>
                <p class="text-xs text-navy/70">{{ $c->island->country?->name }} · {{ $c->created_at->translatedFormat('j M Y') }}</p></div>
            <p class="text-sm"><s class="text-navy/60">{{ \App\Support\Currency::format((float) $c->old_price, $c->currency) }}</s> <strong>{{ \App\Support\Currency::format((float) $c->new_price, $c->currency) }}</strong>
                <span class="text-xs">({{ $c->new_price < $c->old_price ? __('Reduced') : __('Raised') }})</span></p></li>
        @empty<li class="py-6 text-navy/70">{{ __('No price changes yet.') }}</li>@endforelse</ul></div>
</x-app-layout>
