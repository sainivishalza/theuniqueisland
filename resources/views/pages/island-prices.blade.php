<x-app-layout :title="__('What does a private island cost?')" :description="__('Asking prices of the private islands listed today, by price band and by country.')">
    <div class="mx-auto max-w-3xl px-4 py-10">
        <h1 class="text-4xl font-bold">{{ __('What does a private island cost?') }}</h1><div class="gold-rule mt-3"></div>
        <p class="mt-4 text-navy/80">{{ __('Asking prices of the islands listed on this site today, not sale prices. Demo listings are left out.') }}</p>
        @if ($total === 0)
            <p class="mt-6">{{ __('Prices are given on request.') }}</p>
        @else
            <p class="mt-6 font-display text-2xl font-semibold">{{ __('Middle asking price of :count islands: :price', ['count' => $total, 'price' => \App\Support\Currency::format($median, 'USD')]) }}</p>
            <ul class="mt-6 grid gap-3 sm:grid-cols-2">@foreach ($bands as [$low, $high, $count])
                <li class="card p-4"><p class="text-sm text-navy/70">{{ $low === 0 ? __('Under :amount', ['amount' => \App\Support\Currency::format($high, 'USD')]) : ($high === null ? __(':amount and more', ['amount' => \App\Support\Currency::format($low, 'USD')]) : __(':low to :high', ['low' => \App\Support\Currency::format($low, 'USD'), 'high' => \App\Support\Currency::format($high, 'USD')])) }}</p>
                    <p class="font-display text-3xl font-bold tabular-nums">{{ $count }}</p></li>@endforeach</ul>
            <h2 class="mt-10 text-2xl font-semibold">{{ __('By country') }}</h2><div class="gold-rule my-3"></div>
            <ul class="divide-y divide-navy/10">@foreach ($countries as $c)
                <li class="flex flex-wrap items-center justify-between gap-2 py-3"><a class="inline-flex min-h-11 items-center font-semibold underline" href="{{ route('countries.show', strtolower($c['code'])) }}">{{ $c['name'] }} ({{ $c['count'] }})</a>
                    <span class="text-sm">{{ __('From :price', ['price' => \App\Support\Currency::format($c['from'], 'USD')]) }}</span></li>@endforeach</ul>
        @endif
        <x-verify-note class="mt-8" />
        <p class="mt-6"><a class="btn-primary" href="{{ route('islands.buy') }}">{{ __('See islands for sale') }}</a></p>
    </div>
</x-app-layout>
