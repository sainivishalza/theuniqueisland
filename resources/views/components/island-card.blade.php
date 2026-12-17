@props(['island'])
@php($title = $island->getTranslation('title', 'en'))
<article class="card group relative" data-aos="fade-up">
    <a href="{{ route('islands.show', $island->slug) }}" class="block">
        <div class="relative aspect-[4/3] overflow-hidden">
            <x-island-media :island="$island" class="h-full w-full object-cover transition duration-700 group-hover:scale-110" />
            <div class="absolute left-3 top-3 flex gap-2">
                @if ($island->is_featured)<x-badge class="!bg-gold">Featured</x-badge>@endif
                @if ($island->is_verified)<x-badge>Verified</x-badge>@endif
            </div>
        </div>
        <div class="p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-teal">{{ $island->country?->flag }} {{ $island->country?->name }}</p>
            <h3 class="mt-1 text-xl font-semibold">{{ $title }}</h3>
            <p class="mt-1 line-clamp-1 text-sm text-navy/60">{{ $island->getTranslation('tagline', 'en') }}</p>
            <div class="mt-3 flex items-end justify-between text-sm">
                <span class="text-navy/60">{{ rtrim(rtrim(number_format((float) $island->area_ha, 1), '0'), '.') }} ha</span>
                <span class="text-right font-semibold">
                    @if ($island->sale_price){{ \App\Support\Currency::format((float) $island->sale_price, $island->sale_currency) }}@endif
                    @if ($island->rent_price_night)<span class="block text-xs font-normal text-navy/60">{{ \App\Support\Currency::format((float) $island->rent_price_night, $island->rent_currency) }} / night</span>@endif
                </span>
            </div>
        </div>
    </a>
    <button type="button" x-data :class="$store.compare.has('{{ $island->slug }}') ? 'bg-gold' : 'bg-white/90'" @click="$store.compare.toggle('{{ $island->slug }}')"
            class="absolute right-3 top-3 rounded-full px-3 py-1 text-xs font-semibold shadow" aria-label="Compare {{ $title }}">Compare</button>
</article>
