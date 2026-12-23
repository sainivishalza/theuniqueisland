@php
    $desc = trim(strip_tags((string) $island->getTranslation('description', 'en')));
    $panels = array_values(array_filter([
        $desc !== '' ? ['bg-sand text-navy', __('Guiding idea'), \Illuminate\Support\Str::limit($desc, 480)] : null,
        $island->climate ? ['bg-teal-ink text-white', __('Environment'), $island->climate] : null,
        ($island->nearest_airport || $island->boat_access || $island->nearest_city) ? ['bg-navy text-white', __('Getting there'), trim(implode("\n", array_filter([
            $island->nearest_airport ? $island->nearest_airport.($island->airport_distance_km ? ', '.rtrim(rtrim(number_format((float) $island->airport_distance_km, 1), '0'), '.').' km' : '') : null,
            $island->nearest_city ? $island->nearest_city.($island->distance_to_city_km ? ', '.rtrim(rtrim(number_format((float) $island->distance_to_city_km, 1), '0'), '.').' km' : '') : null,
            $island->boat_access,
        ])))] : null,
    ]));
@endphp
<section data-scene="editorial" data-chapter="{{ __('Guiding idea') }}" class="overflow-hidden bg-white">
    @foreach ($panels as [$classes, $heading, $text])
        <div data-panel class="{{ $classes }} px-5 py-20 sm:px-10 {{ $loop->odd ? '' : 'sm:pl-[20%]' }}" style="clip-path: polygon(0 0, 100% {{ $loop->first ? '0' : '4vw' }}, 100% 100%, 0 calc(100% - 4vw));">
            <div class="mx-auto max-w-3xl" data-reveal><div class="mb-4 h-px w-16 bg-gold"></div><h2 class="font-display text-3xl font-bold uppercase">{{ $heading }}</h2><p class="mt-4 whitespace-pre-line text-lg leading-relaxed">{{ $text }}</p></div>
        </div>
    @endforeach
    @if ($island->lat && $island->lng && ! $island->pin_approximate)
        <div class="bg-sand px-5 py-16 text-navy sm:px-10"><div class="mx-auto flex max-w-3xl flex-wrap items-center gap-8" data-reveal>
            <svg viewBox="0 0 120 120" class="h-40 w-40 shrink-0" role="img" aria-label="{{ __('Schematic site plan') }}"><circle cx="60" cy="60" r="54" class="fill-none stroke-gold" stroke-width="1"/><circle cx="60" cy="60" r="{{ $island->area_ha ? max(8, min(40, 8 + log10(max(1, (float) $island->area_ha) + 1) * 14)) : 14 }}" class="fill-teal-ink/35 stroke-navy" stroke-width="1.5"/><path d="M60 6 L64 20 L60 16 L56 20 Z" class="fill-navy"/><text x="60" y="34" text-anchor="middle" font-size="9" class="fill-navy">N</text></svg>
            <div><h2 class="font-display text-2xl font-bold uppercase">{{ __('Site plan') }}</h2><p class="mt-2 text-sm tabular-nums">{{ number_format((float) $island->lat, 4) }}°, {{ number_format((float) $island->lng, 4) }}°</p><p class="mt-2 text-xs text-navy/70">{{ __('Schematic only: not a survey and not to scale.') }}</p><a href="{{ route('islands.show', $island->slug) }}#location" class="mt-3 inline-block text-sm underline decoration-gold">{{ __('Location') }}</a></div></div></div>
    @endif
</section>
