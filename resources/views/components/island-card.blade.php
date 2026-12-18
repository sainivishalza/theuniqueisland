@props(['island', 'level' => 3, 'priority' => false])
@php($title = $island->getTranslation('title', 'en'))
<article class="card group relative">
    <a href="{{ route('islands.show', $island->slug) }}" class="block">
        <div class="relative aspect-[4/3] overflow-hidden">
            <x-island-media :island="$island" :priority="$priority" class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.03]" />
            <div class="absolute left-3 top-3 flex flex-col items-start gap-2">
                @if ($island->is_featured || ! empty($island->plan_featured))<x-badge>{{ __('Featured') }}</x-badge>@endif
                @if ($island->is_verified)<x-badge>{{ __('Verified') }}</x-badge>@endif
            </div>
            <div class="absolute bottom-3 left-3 flex gap-1.5">
                @if ($island->has_panoramas ?? false)<x-badge class="!bg-navy/80 !text-white">{{ __('360° tour') }}</x-badge>@endif
                @if ($island->video_url)<x-badge class="!bg-navy/80 !text-white">{{ __('Video') }}</x-badge>@endif
                @if ($island->has_model ?? false)<x-badge class="!bg-navy/80 !text-white">{{ __('3D model') }}</x-badge>@endif
            </div>
        </div>
        <div class="p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-teal-ink">{{ $island->country?->name }}@if (($island->rating_count ?? 0) > 0) <span class="ml-1 normal-case tracking-normal text-navy/70" aria-label="Rated {{ number_format($island->rating_avg, 1) }} out of 5 from {{ $island->rating_count }} reviews">★ {{ number_format($island->rating_avg, 1) }} ({{ $island->rating_count }})</span>@endif</p>
            <p role="heading" aria-level="{{ $level }}" class="mt-1 font-display text-xl font-semibold">{{ $title }}</p>
            <p class="mt-1 line-clamp-1 text-sm text-navy/70">{{ $island->getTranslation('tagline', 'en') }}</p>
            {{-- The title line: how it is held and whether it has been checked, on every card. --}}
            @php($held = \App\Support\IslandVocab::OWNERSHIP_NOTES[$island->ownership_type][0] ?? null)
            <p class="mt-3 flex items-center gap-2 border-t border-navy/10 pt-3 text-xs text-navy/80"><svg viewBox="0 0 24 24" class="icon" aria-hidden="true"><path d="M7 3h7l5 5v13H7zM14 3v5h5M10 13h6M10 17h6"/></svg><span>{{ $held ?? __('Ownership type not stated') }} · {{ $island->is_verified ? __('Verified listing') : __('Not yet verified') }}</span></p>
            <div class="mt-3 flex items-end justify-between text-sm">
                <span class="text-navy/70">{{ rtrim(rtrim(number_format((float) $island->area_ha, 1), '0'), '.') }} ha</span>
                <span class="text-right font-semibold">
                    @if ($island->sale_price){{ \App\Support\Currency::format((float) $island->sale_price, $island->sale_currency) }}@endif
                    @if (! empty($island->dropped_from))<span class="block text-xs font-semibold text-success">Price reduced from {{ \App\Support\Currency::format((float) $island->dropped_from, $island->sale_currency) }}</span>@endif
                    @if ($island->rent_price_night)<span class="block text-xs font-normal text-navy/70">{{ \App\Support\Currency::format((float) $island->rent_price_night, $island->rent_currency) }} / night</span>@endif
                </span>
            </div>
        </div>
    </a>
    <button type="button" x-data :class="$store.compare.has('{{ $island->slug }}') ? 'bg-navy text-white' : 'bg-white/95'" @click="$store.compare.toggle('{{ $island->slug }}')"
            class="absolute right-3 top-3 flex min-h-11 items-center rounded-full px-4 text-xs font-semibold shadow" aria-label="Compare {{ $title }}">{{ __('Compare') }}</button>
</article>
