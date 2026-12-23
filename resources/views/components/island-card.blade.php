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
            <p class="text-xs font-semibold uppercase tracking-wide text-teal-ink">{{ $island->country?->name }}@if (($island->rating_count ?? 0) > 0) <span class="ml-1 normal-case tracking-normal text-navy/70" aria-label="Rated {{ number_format($island->rating_avg, 1) }} out of 5 from {{ $island->rating_count }} reviews">★ {{ number_format($island->rating_avg, 1) }} ({{ $island->rating_count }})</span>@endif</p>
            <p role="heading" aria-level="{{ $level }}" class="mt-1 font-display text-xl font-semibold">{{ $title }}</p>
            <p class="mt-1 line-clamp-1 text-sm text-navy/70">{{ $island->region ?: $island->getTranslation('tagline', 'en') }}</p>
            {{-- The title line: how it is held and whether it has been checked, on every card. --}}
            @php($held = \App\Support\IslandVocab::OWNERSHIP_NOTES[$island->ownership_type][0] ?? null)
            <p class="mt-3 flex flex-wrap items-center gap-x-2 gap-y-1 border-t border-navy/10 pt-3 text-xs text-navy/80"><span class="badge !min-h-0 !py-0.5">{{ $held ? __($held) : __('Ownership type not stated') }}</span><span class="text-navy/70">{{ $island->is_verified ? __('Verified listing') : __('Not yet verified') }}</span></p>
            <div class="mt-auto flex items-end justify-between pt-3 text-sm">
                <span class="text-navy/70">{{ \App\Support\Area::format($island->area_ha) }}</span>
                <span class="text-end font-display text-lg font-semibold">
                    @if ($island->sale_price){{ \App\Support\Currency::format((float) $island->sale_price, $island->sale_currency) }}@endif
                    @if (! $island->sale_price && ! $island->rent_price_night)<span class="font-sans text-sm font-normal text-navy/70">{{ __('Price on request') }}</span>@endif
                    @if (! empty($island->dropped_from))<span class="block text-xs font-semibold text-success">{{ __('Price reduced from :price', ['price' => \App\Support\Currency::format((float) $island->dropped_from, $island->sale_currency)]) }}</span>@endif
                    @if ($island->rent_price_night)<span class="block text-xs font-normal text-navy/70">{{ __(':price / night', ['price' => \App\Support\Currency::format((float) $island->rent_price_night, $island->rent_currency)]) }}</span>@endif
                </span>
            </div>
        </div>
    </a>
    <div class="absolute right-3 top-3 flex items-center gap-2">
        @auth
            <button type="button" x-data="{ on: @js(\App\Support\Favourites::has($island->id)) }" :aria-pressed="on" aria-label="{{ __('Save') }}: {{ $title }}"
                    @click="fetch('{{ route('favourites.toggle', $island->slug) }}', { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'HX-Request': 'true' } }).then(() => on = !on)"
                    class="flex h-11 w-11 items-center justify-center rounded-full bg-white/95 shadow transition active:scale-90"><svg class="h-5 w-5" :class="on ? 'animate-heart-pop fill-danger text-danger' : 'fill-none text-navy'" aria-hidden="true" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 21s-7-4.4-9.5-9A5.5 5.5 0 0 1 12 6a5.5 5.5 0 0 1 9.5 6c-2.5 4.6-9.5 9-9.5 9z"/></svg></button>
        @else
            <a href="{{ route('login') }}" aria-label="{{ __('Save') }}: {{ $title }}" class="flex h-11 w-11 items-center justify-center rounded-full bg-white/95 shadow transition active:scale-90"><svg class="h-5 w-5 fill-none text-navy" aria-hidden="true" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 21s-7-4.4-9.5-9A5.5 5.5 0 0 1 12 6a5.5 5.5 0 0 1 9.5 6c-2.5 4.6-9.5 9-9.5 9z"/></svg></a>
        @endauth
    <button type="button" x-data :class="$store.compare.has('{{ $island->slug }}') ? 'bg-navy text-white' : 'bg-white/95'" @click="$store.compare.toggle('{{ $island->slug }}')"
            class="flex min-h-11 items-center rounded-full px-4 text-xs font-semibold shadow" aria-label="Compare {{ $title }}">{{ __('Compare') }}</button>
    </div>
</article>
