<x-wizard :island="$island" :step="$step" :steps="$steps">
    @php($cur = \App\Support\Currency::SUPPORTED)
    @if (in_array($island->listing_type, ['sale', 'both']))
        @php($hint = app(\App\Support\Valuation::class)->estimate($island))
        @if ($hint)<p class="rounded-xl bg-sand p-3 text-xs">{{ __('Similar listings ask about') }} <strong>{{ \App\Support\Currency::format($hint['low'], $hint['currency']) }} – {{ \App\Support\Currency::format($hint['high'], $hint['currency']) }}</strong> {{ __('for an island of :area ha (:count :scope). A starting point only: price it for your own island.', ['area' => rtrim(rtrim(number_format((float) $island->area_ha, 1), '0'), '.'), 'count' => $hint['count'], 'scope' => $hint['scope']]) }}</p>@endif
        <div class="grid gap-3 sm:grid-cols-2"><input name="sale_price" type="number" min="1" step="any" value="{{ old('sale_price', $island->sale_price) }}" placeholder="{{ __('Sale price') }}" required class="field">
            <select name="sale_currency" aria-label="{{ __('Currency') }}" class="field">@foreach ($cur as $c)<option @selected(old('sale_currency', $island->sale_currency) === $c)>{{ $c }}</option>@endforeach</select></div>
    @else <input type="hidden" name="sale_currency" value="{{ $island->sale_currency }}"> @endif
    @if (in_array($island->listing_type, ['rent', 'both']))
        <div class="grid gap-3 sm:grid-cols-3"><input name="rent_price_night" type="number" min="1" step="any" value="{{ old('rent_price_night', $island->rent_price_night) }}" placeholder="{{ __('Price per night') }}" required class="field">
            <input name="rent_price_week" type="number" min="1" step="any" value="{{ old('rent_price_week', $island->rent_price_week) }}" placeholder="{{ __('Price per week') }}" class="field">
            <select name="rent_currency" aria-label="{{ __('Currency') }}" class="field">@foreach ($cur as $c)<option @selected(old('rent_currency', $island->rent_currency) === $c)>{{ $c }}</option>@endforeach</select></div>
        <input name="rent_price_month" type="number" min="1" step="any" value="{{ old('rent_price_month', $island->rent_price_month) }}" placeholder="{{ __('Price per month (long stays, optional)') }}" class="field">
        <input name="min_nights" type="number" min="1" value="{{ old('min_nights', $island->min_nights) }}" placeholder="{{ __('Minimum nights') }}" class="field">
        <p class="text-sm">{{ __('Block dates you cannot rent on the') }} <a class="underline" href="{{ route('host.availability', $island) }}">{{ __('availability calendar') }}</a>.</p>
    @else <input type="hidden" name="rent_currency" value="{{ $island->rent_currency }}"> @endif
    <p class="text-xs text-navy/70">{{ __('Prices are shown to visitors in their chosen currency. No payment is taken on this site.') }}</p>
</x-wizard>
