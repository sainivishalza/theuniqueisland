@php
    $title = $island->getTranslation('title', 'en');
    $rows = [
        'How you get there' => $island->boat_access,
        'Nearest airport' => $island->nearest_airport ? $island->nearest_airport.($island->airport_distance_km ? ', '.(float) $island->airport_distance_km.' km' : '') : null,
        'Minutes from the airport' => $island->airport_minutes,
        'Nearest town' => $island->nearest_city ? $island->nearest_city.($island->distance_to_city_km ? ', '.(float) $island->distance_to_city_km.' km' : '') : null,
        'Power' => array_intersect(['power', 'solar'], (array) $island->amenities) ? implode(' and ', array_map(fn ($a) => \App\Support\IslandVocab::AMENITIES[$a], array_intersect(['power', 'solar'], (array) $island->amenities))) : null,
        'Fresh water' => in_array('water', (array) $island->amenities, true) ? 'Listed' : null,
        'Internet' => in_array('wifi', (array) $island->amenities, true) ? 'Wi-Fi listed' : null,
        'Dock' => in_array('dock', (array) $island->amenities, true) ? 'Listed' : null,
        'Airstrip' => in_array('airstrip', (array) $island->amenities, true) ? 'Listed' : null,
        'Climate' => $island->climate,
        'Legal right of access, permits and easements' => null,
    ];
@endphp
<x-app-layout :title="'Access and infrastructure: '.$title">
    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6"><p class="text-sm"><a class="underline" href="{{ route('islands.show', $island->slug) }}">{{ __('Back to :name', ['name' => $title]) }}</a></p>
        <h1 class="mt-3 text-3xl sm:text-4xl">{{ __('Access and infrastructure') }}</h1>
        <p class="mt-2 text-sm text-navy/70">{{ __('What the host has stated. We have not checked it. "Not stated" means ask before you rely on it.') }}</p>
        <dl class="mt-6 divide-y divide-navy/10">@foreach ($rows as $label => $value)<div class="grid gap-1 py-3 text-sm sm:grid-cols-2"><dt class="font-semibold">{{ $label }}</dt><dd class="{{ $value ? '' : 'text-navy/60' }}">{{ $value ?: 'Not stated' }}</dd></div>@endforeach</dl>
        @if ($island->lat && $island->lng)<div class="no-print mt-6 text-sm" x-data="{ km: null, error: '', go() { navigator.geolocation.getCurrentPosition(p => { const r = d => d * Math.PI / 180, a = Math.sin(r({{ (float) $island->lat }} - p.coords.latitude) / 2) ** 2 + Math.cos(r(p.coords.latitude)) * Math.cos(r({{ (float) $island->lat }})) * Math.sin(r({{ (float) $island->lng }} - p.coords.longitude) / 2) ** 2; this.km = Math.round(12742 * Math.asin(Math.sqrt(a))) }, () => this.error = 'We could not read your location.') } }">
            <button type="button" class="btn-ghost" @click="go()">{{ __('How far is it from me?') }}</button>
            <p class="mt-2" x-show="km !== null" x-cloak>{{ __('About') }} <span x-text="km?.toLocaleString()"></span> {{ __('km in a straight line. Travel is longer. Your location stays in your browser.') }}</p><p class="mt-2" x-show="error" x-text="error" x-cloak></p></div>@endif
        @if ($weather)<h2 class="mt-10 text-2xl">{{ __('Typical weather by month') }}</h2><p class="mt-1 text-xs text-navy/70">{{ __('Long-term averages near this place, from NASA POWER. Not a forecast.') }}</p>
            <div class="mt-3 overflow-x-auto"><table class="w-full text-left text-sm"><thead><tr><th class="py-2">{{ __('Month') }}</th><th>{{ __('Average temperature') }}</th><th>{{ __('Rain') }}</th></tr></thead><tbody>@foreach ($weather as $w)<tr class="border-t border-navy/10"><td class="py-2">{{ $w['month'] }}</td><td>{{ $w['temp'] }} °C</td><td>{{ $w['rain'] }} mm</td></tr>@endforeach</tbody></table></div>@endif
        <button type="button" class="no-print btn-ghost mt-6" onclick="window.print()">{{ __('Print or save as PDF') }}</button></div>
</x-app-layout>
