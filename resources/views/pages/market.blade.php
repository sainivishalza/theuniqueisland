<x-app-layout title="{{ __('Asking prices') }}" description="Median asking price per hectare from listings on this site.">
    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6"><h1 class="text-3xl sm:text-4xl">{{ __('Asking prices') }}</h1>
        <p class="mt-2 text-sm text-navy/70">{{ __('Median asking price per hectare from real listings on this site. These are asking prices, not sale prices, and not an appraisal.') }}</p>
        @if ($rows->isEmpty())<p class="mt-8">{{ __('Not enough real listings yet. A figure appears once a country has at least :count.', ['count' => \App\Http\Controllers\Web\InfoController::MARKET_MINIMUM]) }}</p>
        @else<div class="mt-6 overflow-x-auto"><table class="w-full text-left text-sm"><thead><tr><th class="py-2">{{ __('Country') }}</th><th>{{ __('Listings') }}</th><th>{{ __('Median per hectare') }}</th></tr></thead><tbody>@foreach ($rows as $r)<tr class="border-t border-navy/10"><td class="py-3">{{ $r['country'] }}</td><td>{{ $r['count'] }}</td><td>{{ \App\Support\Currency::format($r['median'], $r['currency']) }}</td></tr>@endforeach</tbody></table></div>@endif
        <a href="{{ route('islands.buy') }}" class="btn-primary mt-8">{{ __('Explore islands for sale') }}</a>
    </div>
</x-app-layout>
