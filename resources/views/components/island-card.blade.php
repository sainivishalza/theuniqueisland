@props(['island', 'level' => 3, 'priority' => false])
@php($title = $island->getTranslation('title', 'en'))
<article class="card group relative flex flex-col">
    <a href="{{ route('islands.show', $island->slug) }}" class="flex h-full flex-col">
        <div class="relative aspect-[4/3] overflow-hidden">
            <x-island-media :island="$island" :priority="$priority" class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.03]" />
            <div class="absolute left-3 top-3 flex flex-col items-start gap-2">
                @if ($island->is_demo)<x-badge>{{ __('Demo listing') }}</x-badge>@endif
                @if ($island->is_featured || ! empty($island->plan_featured))<x-badge>{{ __('Featured') }}</x-badge>@endif
                @if ($island->is_verified)<x-badge>{{ __('Verified') }}</x-badge>@endif
            </div>
            <div class="absolute bottom-3 left-3 flex gap-1.5">
                @if ($island->has_panoramas ?? false)<x-badge class="!bg-navy/80 !text-white">{{ __('360° tour') }}</x-badge>@endif
                @if ($island->video_url)<x-badge class="!bg-navy/80 !text-white">{{ __('Video') }}</x-badge>@endif
                @if ($island->has_model ?? false)<x-badge class="!bg-navy/80 !text-white">{{ __('3D model') }}</x-badge>@endif
            </div>
        </div>
        <div class="flex flex-1 flex-col p-5">
            @php($held = \App\Support\IslandVocab::OWNERSHIP_NOTES[$island->ownership_type][0] ?? null)
            @php($country = $island->country?->name)
            @php($place = $island->region && $country && str_contains($island->region, $country) ? $island->region : implode(', ', array_filter([$island->region, $country])))
            <p role="heading" aria-level="{{ $level }}" class="line-clamp-2 text-balance font-display text-xl font-semibold leading-snug">{{ $title }}</p>
            <p class="mt-1 flex items-center gap-2 text-sm text-navy/70"><span class="line-clamp-1">{{ $place }}</span>@if (($island->rating_count ?? 0) > 0)<span class="shrink-0" aria-label="Rated {{ number_format($island->rating_avg, 1) }} out of 5 from {{ $island->rating_count }} reviews">★ {{ number_format($island->rating_avg, 1) }} ({{ $island->rating_count }})</span>@endif</p>
            <div class="mt-auto pt-4">
                <p class="flex flex-wrap items-baseline gap-x-2 tabular-nums">
                    @if ($island->sale_price)<span class="font-display text-2xl font-semibold">{{ \App\Support\Currency::format((float) $island->sale_price, $island->sale_currency) }}</span>@endif
                    @if ($island->rent_price_night)<span class="{{ $island->sale_price ? 'text-sm text-navy/70' : 'font-display text-2xl font-semibold' }}">{{ __(':price / night', ['price' => \App\Support\Currency::format((float) $island->rent_price_night, $island->rent_currency)]) }}</span>@endif
                    @if (! $island->sale_price && ! $island->rent_price_night)<span class="text-base text-navy/70">{{ __('Price on request') }}</span>@endif
                </p>
                @if (! empty($island->dropped_from))<p class="text-xs font-semibold text-success">{{ __('Price reduced from :price', ['price' => \App\Support\Currency::format((float) $island->dropped_from, $island->sale_currency)]) }}</p>@endif
                {{-- The title line: how it is held, on every card. A check is only claimed by the Verified badge. --}}
                <p class="mt-3 flex flex-wrap justify-between gap-x-3 border-t border-navy/10 pt-3 text-sm text-navy/80"><span>{{ $held ? __($held) : __('Ownership type not stated') }}</span><span class="tabular-nums" dir="ltr">{{ \App\Support\Area::format($island->area_ha) }}</span></p>
            </div>
        </div>
    </a>
    <div class="absolute right-3 top-3 flex items-center gap-2">
        @auth
            <button type="button" x-data="{ on: @js(\App\Support\Favourites::has($island->id)) }" :aria-pressed="on" aria-label="{{ __('Save') }}: {{ $title }}"
                    @click="fetch('{{ route('favourites.toggle', $island->slug) }}', { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'HX-Request': 'true' } }).then(() => on = !on)"
                    class="flex h-11 w-11 items-center justify-center rounded-full bg-white/95 shadow transition active:scale-90"><svg class="h-5 w-5" :class="on ? 'animate-heart-pop fill-danger text-danger' : 'fill-none text-navy'" aria-hidden="true" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 21s-7-4.4-9.5-9A5.5 5.5 0 0 1 12 6a5.5 5.5 0 0 1 9.5 6c-2.5 4.6-9.5 9-9.5 9z"/></svg></button>
        @else
            <button type="button" x-data :aria-pressed="$store.saved.has('{{ $island->slug }}')" @click="$store.saved.toggle('{{ $island->slug }}')" aria-label="{{ __('Save') }}: {{ $title }}" data-guest-save class="flex h-11 w-11 items-center justify-center rounded-full bg-white/95 shadow transition active:scale-90"><svg class="h-5 w-5" :class="$store.saved.has('{{ $island->slug }}') ? 'fill-danger text-danger' : 'fill-none text-navy'" aria-hidden="true" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 21s-7-4.4-9.5-9A5.5 5.5 0 0 1 12 6a5.5 5.5 0 0 1 9.5 6c-2.5 4.6-9.5 9-9.5 9z"/></svg></button>
        @endauth
    <button type="button" x-data :class="$store.compare.has('{{ $island->slug }}') ? 'bg-navy text-white' : 'bg-white/95 text-navy'" :aria-pressed="$store.compare.has('{{ $island->slug }}')" @click="$store.compare.toggle('{{ $island->slug }}')"
            class="flex h-11 w-11 items-center justify-center rounded-full shadow transition active:scale-90" aria-label="{{ __('Compare') }}: {{ $title }}" title="{{ __('Compare') }}"><svg class="h-5 w-5 fill-none" aria-hidden="true" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M7 4 3 8l4 4M3 8h14M17 12l4 4-4 4M21 16H7"/></svg></button>
    </div>
</article>
