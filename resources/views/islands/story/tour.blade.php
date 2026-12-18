@foreach ($tour['panoramas'] as $p)
<section data-scene="tour" data-chapter="{{ $p['label'] }}" class="relative flex h-[85dvh] min-h-[26rem] items-end overflow-hidden bg-navy text-white">
    <img src="{{ $p['preview'] ?? $p['url'] }}" alt="{{ $p['label'] }}" loading="lazy" class="story-bg story-pan absolute inset-0 h-full w-full object-cover">
    <div class="absolute inset-0 bg-gradient-to-t from-navy/90 via-transparent to-navy/20" aria-hidden="true"></div>
    <div class="relative z-10 w-full px-5 pb-14 sm:px-10" data-reveal>
        <p class="text-sm font-semibold uppercase tracking-[0.25em] text-gold">{{ $loop->first && $caption ? $caption : __('360 photo tour') }}</p>
        <h2 class="mt-2 font-display text-4xl font-bold uppercase sm:text-6xl">{{ $p['label'] }}</h2>
        <button type="button" class="btn-primary mt-5 !min-h-11" data-tour-open data-start="{{ $p['id'] }}">{{ __('Explore in 360') }}</button>
    </div>
</section>
@endforeach
