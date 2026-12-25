<x-app-layout :title="__('Private island market report, :month', ['month' => $report['month']->translatedFormat('F Y')])" :description="__('Monthly figures on private islands listed for sale: new listings, price drops and median asking prices by country.')">
    <div class="mx-auto max-w-4xl px-4 py-10"><h1 class="text-4xl font-bold">{{ __('Private island market report, :month', ['month' => $report['month']->translatedFormat('F Y')]) }}</h1><div class="gold-rule mt-3"></div>
        <p class="mt-4 text-sm text-navy/70">{{ __('From the listings on this site. These are asking prices, not sale prices, turned into US dollars.') }} <a class="underline" href="{{ route('market.report.pdf') }}">{{ __('Download as PDF') }}</a></p>
        <dl class="mt-6 grid grid-cols-2 gap-4 rounded-2xl bg-sand p-6 sm:grid-cols-4">
            @foreach ([__('Live listings') => $report['live'], __('New this month') => $report['new'], __('Sold this month') => $report['sold'], __('Price drops this month') => $report['drops']] as $label => $value)
                <div><dt class="text-xs uppercase tracking-wide text-navy/70">{{ $label }}</dt><dd class="font-display text-3xl font-semibold tabular-nums">{{ number_format($value) }}</dd></div>
            @endforeach
        </dl>
        @if ($report['countries'])<h2 class="mt-10 text-2xl font-semibold">{{ __('Median asking price by country') }}</h2><div class="gold-rule my-3"></div>
            <table class="w-full text-sm"><thead><tr class="text-start text-xs uppercase tracking-wide text-navy/70"><th class="py-2 text-start">{{ __('Country') }}</th><th class="py-2 text-end">{{ __('Listings') }}</th><th class="py-2 text-end">{{ __('Median asking price') }}</th></tr></thead>
                <tbody>@foreach ($report['countries'] as $row)<tr class="border-t border-navy/10"><td class="py-2">{{ $row['country'] }}</td><td class="py-2 text-end tabular-nums">{{ $row['count'] }}</td><td class="py-2 text-end tabular-nums">{{ \App\Support\Currency::format($row['median'], 'USD') }}</td></tr>@endforeach</tbody></table>
            <p class="mt-2 text-xs text-navy/70">{{ __('Countries with at least 3 islands for sale.') }}</p>@endif
        <p class="mt-8 text-sm"><a class="underline" href="{{ route('market') }}">{{ __('Price per hectare by country') }}</a> · <a class="underline" href="{{ route('price-changes') }}">{{ __('Recent price changes') }}</a></p>
    </div>
</x-app-layout>
