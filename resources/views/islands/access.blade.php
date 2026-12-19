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
    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6"><p class="text-sm"><a class="underline" href="{{ route('islands.show', $island->slug) }}">Back to {{ $title }}</a></p>
        <h1 class="mt-3 text-3xl sm:text-4xl">Access and infrastructure</h1>
        <p class="mt-2 text-sm text-navy/70">What the host has stated. We have not checked it. "Not stated" means ask before you rely on it.</p>
        <dl class="mt-6 divide-y divide-navy/10">@foreach ($rows as $label => $value)<div class="grid gap-1 py-3 text-sm sm:grid-cols-2"><dt class="font-semibold">{{ $label }}</dt><dd class="{{ $value ? '' : 'text-navy/60' }}">{{ $value ?: 'Not stated' }}</dd></div>@endforeach</dl>
        <button type="button" class="no-print btn-ghost mt-6" onclick="window.print()">Print or save as PDF</button></div>
</x-app-layout>
