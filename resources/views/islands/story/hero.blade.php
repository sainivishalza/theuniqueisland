<section data-scene="hero" data-chapter="{{ $title }}" class="relative flex h-[100dvh] min-h-[32rem] items-end overflow-hidden bg-navy text-white">
    @if ($video)
        <video data-story-video src="{{ $island->video_url }}" poster="{{ $hero?->getUrl('hero') }}" preload="none" muted loop playsinline class="story-bg absolute inset-0 h-full w-full object-cover" aria-hidden="true"></video>
    @elseif (! $hero && $tour['panoramas'])
        <img src="{{ $tour['panoramas'][0]['preview'] }}" alt="" fetchpriority="high" class="story-bg story-zoom absolute inset-0 h-full w-full object-cover">
    @else
        <x-island-media :island="$island" conversion="hero" :priority="true" class="story-bg story-zoom absolute inset-0 h-full w-full object-cover object-[50%_40%] portrait:object-[40%_50%]" />
    @endif
    <div class="absolute inset-0 bg-gradient-to-t from-navy via-navy/30 to-navy/50" aria-hidden="true"></div>
    <div class="relative z-10 w-full px-5 pb-16 sm:px-10">
        <div class="mb-4 flex flex-wrap gap-2">
            @foreach ($tour['modes'] as $mode)<x-badge class="{{ $mode === 'illustrated' ? '!bg-white/20 !text-white' : '!bg-teal-ink !text-white' }}">{{ __(\App\Support\Tour::labels()[$mode][0]) }}</x-badge>@endforeach
        </div>
        <p class="text-sm font-semibold uppercase tracking-[0.25em] text-gold">{{ $island->country?->flag }} {{ $island->region }}{{ $island->region ? ', ' : '' }}{{ $island->country?->name }}</p>
        <h1 class="story-name mt-2 font-display font-extrabold uppercase leading-[0.9] tracking-tight" style="--vw: {{ $vw }}; --vwp: {{ $vwp }}" >@foreach ([$lineOne, $lineTwo] as $line)<span class="block landscape:inline">@foreach (array_filter(explode(' ', $line)) as $word)<span class="story-word" style="--i: {{ $loop->parent->index * 2 + $loop->index }}">{{ $word }}</span> @endforeach</span> @endforeach</h1>
        <div class="mt-6 flex flex-wrap items-center gap-3" data-reveal>
            @if ($island->sale_price)<span class="rounded-full bg-gold px-5 py-2 font-semibold text-navy">{{ \App\Support\Currency::format((float) $island->sale_price, $island->sale_currency) }}</span>@endif
            @if ($island->rent_price_night)<span class="rounded-full bg-white/15 px-5 py-2 font-semibold backdrop-blur">{{ \App\Support\Currency::format((float) $island->rent_price_night, $island->rent_currency) }} / {{ __('night') }}</span>@endif
        </div>
        <div class="mt-6 flex flex-wrap gap-3">
            @if ($tour['panoramas'])<button type="button" class="btn-primary !min-h-11" data-tour-open>{{ __('Explore in 360') }}</button>@endif
            <a href="{{ route('islands.show', $island->slug) }}#enquire" class="btn-ghost !min-h-11 !border-white/60 !text-white">{{ __('Make an enquiry') }}</a>
        </div>
        <p class="story-cue mt-8 text-xs uppercase tracking-[0.3em] text-white/70" aria-hidden="true">{{ __('Scroll') }} ↓</p>
    </div>
</section>
