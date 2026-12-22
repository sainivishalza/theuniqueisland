<x-app-layout title="Map pins" description="Staff tool.">
    <div class="mx-auto max-w-5xl px-4 py-8">
        <h1 class="text-3xl font-bold">Missing map pins ({{ $left }})</h1>
        <p class="mt-1 text-sm"><a class="underline" href="/admin/islands">Back to admin</a></p>
        @if (! $island)
            <p class="mt-6">Every live listing has a pin.</p>
        @else
            <div class="mt-4 rounded-2xl bg-sand p-4 text-sm">
                <p class="text-lg font-semibold">{{ $island->getTranslation('title', 'en') }}</p>
                <p>{{ $island->region }}, {{ $island->country?->name }}@if ($island->area_ha) · {{ \App\Support\Area::format($island->area_ha) }}@endif</p>
                <p class="mt-1"><a class="underline" target="_blank" rel="noopener noreferrer" href="https://www.google.com/maps/search/{{ rawurlencode($island->getTranslation('title', 'en').', '.$island->region.', '.$island->country?->name) }}">Search this name on Google Maps</a></p>
                @if ($island->proposed_lat)<p class="mt-1 font-semibold">The broker suggested this position: it is already marked. Check it, then save.</p>@endif
            </div>
            <form method="post" action="{{ route('staff.pins.store', $island) }}" class="mt-4" x-data="pinMap(@js($island->proposed_lat === null ? null : (float) $island->proposed_lat), @js($island->proposed_lng === null ? null : (float) $island->proposed_lng), true, @js($near))">@csrf
                <div x-ref="map" class="h-[60vh] w-full rounded-2xl"></div>
                <input type="hidden" name="lat" :value="lat"><input type="hidden" name="lng" :value="lng">
                <div class="mt-3 flex flex-wrap items-center gap-3">
                    <button class="btn-primary" :disabled="lat === ''">Save and next</button>
                    <a class="btn-ghost" href="{{ route('staff.pins', ['after' => $island->id]) }}">Skip</a>
                    <span class="text-sm" x-text="lat === '' ? 'Click the island on the map' : lat + ', ' + lng"></span>
                </div>
            </form>
        @endif
    </div>
</x-app-layout>
