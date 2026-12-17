<x-wizard :island="$island" :step="$step" :steps="$steps">
    @php($cur = \App\Support\Currency::SUPPORTED)
    @if (in_array($island->listing_type, ['sale', 'both']))
        <div class="grid gap-3 sm:grid-cols-2"><input name="sale_price" type="number" min="1" step="any" value="{{ old('sale_price', $island->sale_price) }}" placeholder="Sale price" required class="rounded-xl border-navy/20">
            <select name="sale_currency" class="rounded-xl border-navy/20">@foreach ($cur as $c)<option @selected(old('sale_currency', $island->sale_currency) === $c)>{{ $c }}</option>@endforeach</select></div>
    @else <input type="hidden" name="sale_currency" value="{{ $island->sale_currency }}"> @endif
    @if (in_array($island->listing_type, ['rent', 'both']))
        <div class="grid gap-3 sm:grid-cols-3"><input name="rent_price_night" type="number" min="1" step="any" value="{{ old('rent_price_night', $island->rent_price_night) }}" placeholder="Price per night" required class="rounded-xl border-navy/20">
            <input name="rent_price_week" type="number" min="1" step="any" value="{{ old('rent_price_week', $island->rent_price_week) }}" placeholder="Price per week" class="rounded-xl border-navy/20">
            <select name="rent_currency" class="rounded-xl border-navy/20">@foreach ($cur as $c)<option @selected(old('rent_currency', $island->rent_currency) === $c)>{{ $c }}</option>@endforeach</select></div>
        <input name="min_nights" type="number" min="1" value="{{ old('min_nights', $island->min_nights) }}" placeholder="Minimum nights" class="w-full rounded-xl border-navy/20">
        <p class="text-sm">Block dates you cannot rent on the <a class="underline" href="{{ route('host.availability', $island) }}">availability calendar</a>.</p>
    @else <input type="hidden" name="rent_currency" value="{{ $island->rent_currency }}"> @endif
    <p class="text-xs text-navy/60">Prices are shown to visitors in their chosen currency. No payment is taken on this site.</p>
</x-wizard>
