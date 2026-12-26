<section data-scene="approach" data-chapter="{{ __('The approach') }}" class="relative flex h-[100dvh] min-h-[28rem] items-center overflow-hidden bg-navy text-white">
    @if ($video)
        <video data-story-video src="{{ $island->video_url }}" poster="{{ $hero?->getUrl('hero') }}" preload="none" muted loop playsinline class="story-bg absolute inset-0 h-full w-full object-cover" aria-label="{{ __('Video of') }} {{ $title }}"></video>
    @elseif ($photos->get(1))
        <img src="{{ $photos->get(1)->getUrl('hero') }}" alt="{{ $island->title }}" loading="lazy" class="story-bg absolute inset-0 h-full w-full object-cover">
    @endif
    <div class="absolute inset-0 bg-navy/40" aria-hidden="true"></div>
    <div class="relative z-10 px-5 sm:px-10" data-reveal>
        <p class="text-sm font-semibold uppercase tracking-[0.25em] text-gold">{{ $video ? __('Drone video') : __('The island') }}</p>
        <h2 class="mt-2 font-display text-5xl font-bold uppercase sm:text-7xl">{{ $caption ?: __('The approach') }}</h2>
        @if ($island->nearest_airport || $island->nearest_city)<p class="mt-4 max-w-md text-white/85">{{ $island->nearest_city ? $island->nearest_city.($island->distance_to_city_km ? ', '.rtrim(rtrim(number_format((float) $island->distance_to_city_km, 1), '0'), '.').' km' : '') : '' }}</p>@endif
    </div>
</section>
