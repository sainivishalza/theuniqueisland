@php
    $facts = array_filter([
        [__('Area'), $island->area_ha ? (float) $island->area_ha : null, 1, 'ha'],
        [__('Bedrooms'), $island->bedrooms ?: null, 0, ''],
        [__('Guests'), $island->max_guests ?: null, 0, ''],
        [__('Airport'), $island->airport_distance_km ? (float) $island->airport_distance_km : null, 1, 'km'],
    ], fn ($f) => $f[1]);
    $mine = $island->pricePerHectare();
    $typical = $valuation['mid'] ?? null;
    $scale = max($mine ?? 0, $typical ?? 0, 1);
    $labels = \App\Support\IslandVocab::AMENITIES;
@endphp
<section data-scene="analysis" data-chapter="{{ __('Key facts') }}" class="bg-sand px-5 py-20 text-navy sm:px-10">
    <div class="mx-auto max-w-5xl">
        <p class="text-sm font-semibold uppercase tracking-[0.25em] text-teal-ink" data-reveal>{{ $caption ?: __('Key facts') }}</p>
        <dl class="mt-6 grid grid-cols-2 gap-6 sm:grid-cols-4" data-reveal>
            @foreach ($facts as [$label, $value, $decimals, $unit])
                <div><dt class="text-xs uppercase tracking-widest text-navy/70">{{ $label }}</dt><dd class="font-display text-5xl font-bold"><span data-count="{{ $value }}" data-decimals="{{ $decimals }}">{{ number_format($value, $decimals) }}</span> <span class="text-xl">{{ $unit }}</span></dd></div>
            @endforeach
        </dl>
        @if ($mine && $typical)
            <div class="mt-12" data-reveal>
                <h3 class="font-display text-2xl font-semibold">{{ __('Asking price per hectare') }}</h3>
                <div class="mt-4 space-y-3 text-sm">
                    <div><p class="mb-1 flex justify-between"><span>{{ __('This island') }}</span><span class="font-semibold">{{ \App\Support\Currency::format($mine, $island->sale_currency) }}</span></p><div class="h-3 rounded-full bg-navy/10"><div data-bar class="h-3 rounded-full bg-teal-ink" style="width: {{ round($mine / $scale * 100) }}%"></div></div></div>
                    <div><p class="mb-1 flex justify-between"><span>{{ __('Similar listings (typical)') }}</span><span class="font-semibold">{{ \App\Support\Currency::format($typical, $island->sale_currency) }}</span></p><div class="h-3 rounded-full bg-navy/10"><div data-bar class="h-3 rounded-full bg-gold" style="width: {{ round($typical / $scale * 100) }}%"></div></div></div>
                </div>
                <p class="mt-3 text-xs text-navy/70">{{ __('Based on asking prices on this site only. It is not an appraisal.') }}</p>
            </div>
        @endif
        @if ($island->amenities)<ul class="mt-12 flex flex-wrap gap-2" data-reveal>@foreach ($island->amenities as $a)<li class="rounded-full bg-white px-4 py-2 text-sm shadow-sm">{{ $labels[$a] ?? ucfirst($a) }}</li>@endforeach</ul>@endif
    </div>
</section>
