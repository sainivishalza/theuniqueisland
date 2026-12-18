<x-app-layout title="{{ __('Private islands for sale and rent') }}" description="Buy or rent a private island anywhere in the world, with honest ownership information." :transparent="true">
    @foreach ($sections as $section)
        @switch($section)
            @case('hero')
                <section class="relative flex min-h-screen items-center overflow-hidden bg-navy text-white" x-data="parallax">
                    <div class="absolute -inset-x-4 -top-10 bottom-0 animate-[zoom_30s_ease-in-out_infinite_alternate] bg-gradient-to-br from-navy via-navy to-teal/70" :style="`transform: translateY(${y}px)`"></div>
                    @if ($heroVideo)<video class="absolute inset-0 h-full w-full object-cover opacity-50" src="{{ $heroVideo }}" autoplay muted loop playsinline aria-hidden="true"></video>@endif
                    <div class="relative mx-auto w-full max-w-7xl px-4 sm:px-6">
                        <h1 class="hero-in max-w-3xl text-5xl font-bold leading-tight md:text-7xl">{{ __('Find an island of your own.') }}</h1>
                        <div class="gold-rule my-6" data-aos="fade-up" data-aos-delay="100"></div>
                        <p class="hero-in-2 max-w-xl text-lg text-white/80">{{ __('Buy or rent private islands worldwide, with honest ownership information.') }}</p>
                        <form action="{{ route('islands.buy') }}" method="GET" x-data="{ mode: 'buy' }" :action="mode === 'buy' ? '{{ route('islands.buy') }}' : '{{ route('islands.rent') }}'"
                              class="mt-10 max-w-4xl rounded-3xl bg-white/15 p-4 shadow-2xl ring-1 ring-white/30 backdrop-blur-xl" data-aos="fade-up" data-aos-delay="250">
                            <div class="mb-3 flex gap-2">
                                <button type="button" class="rounded-full px-5 py-2 text-sm font-semibold" :class="mode==='buy' ? 'bg-gold text-navy' : 'text-white'" @click="mode='buy'">{{ __('Buy') }}</button>
                                <button type="button" class="rounded-full px-5 py-2 text-sm font-semibold" :class="mode==='rent' ? 'bg-gold text-navy' : 'text-white'" @click="mode='rent'">{{ __('Rent') }}</button>
                            </div>
                            <div class="grid gap-2 md:grid-cols-[1fr_9rem_9rem_auto]">
                                <input name="q" placeholder="{{ __('Destination, region or island') }}" class="rounded-xl border-0 text-navy" aria-label="{{ __('Destination') }}">
                                <input name="max_price" type="number" min="0" placeholder="{{ __('Max price') }}" class="rounded-xl border-0 text-navy" aria-label="{{ __('Max price') }}">
                                <input name="min_ha" type="number" min="0" step="any" placeholder="{{ __('Min ha') }}" class="rounded-xl border-0 text-navy" aria-label="{{ __('Minimum size in hectares') }}">
                                <button class="btn-gold">{{ __('Search') }}</button>
                            </div>
                            <div class="mt-3 grid gap-2 md:grid-cols-3" x-show="mode==='rent'" x-cloak>
                                <input name="check_in" type="date" class="rounded-xl border-0 text-navy" aria-label="{{ __('Check in') }}"><input name="check_out" type="date" class="rounded-xl border-0 text-navy" aria-label="{{ __('Check out') }}"><input name="guests" type="number" min="1" placeholder="{{ __('Guests') }}" class="rounded-xl border-0 text-navy" aria-label="{{ __('Guests') }}">
                            </div>
                        </form>
                        <div class="mt-6 flex flex-wrap gap-2" data-aos="fade-up" data-aos-delay="300">
                            @foreach ([__('Tropical') => ['island_type' => 'ocean'], __('Lake') => ['island_type' => 'lake'], __('Under $100k') => ['max_price' => 100000], __('Luxury') => ['min_price' => 1000000], __('Rent for a week') => 'rent'] as $label => $q)
                                <a href="{{ $q === 'rent' ? route('islands.rent') : route('islands.buy', $q) }}" class="rounded-full border border-white/40 px-4 py-1.5 text-sm text-white hover:bg-white hover:text-navy">{{ $label }}</a>
                            @endforeach
                        </div>
                    </div>
                </section>
                <section class="bg-sand py-12"><div class="mx-auto grid max-w-5xl grid-cols-3 gap-6 px-4 text-center">
                    @foreach ($stats as $label => $n)<div x-data="counter({{ $n }})"><p class="font-display text-4xl font-bold text-teal-ink md:text-5xl" x-text="value.toLocaleString()">0</p><p class="text-sm uppercase tracking-wide">{{ $label }}</p></div>@endforeach
                </div></section>
                @break
            @case('featured')
                @if ($featured->isNotEmpty())
                    <section class="mx-auto max-w-7xl px-4 py-20 sm:px-6"><h2 class="text-4xl font-bold" data-aos="fade-up">{{ __('Featured islands') }}</h2><div class="gold-rule mt-3"></div>
                        <div class="-mx-4 mt-8 flex snap-x gap-6 overflow-x-auto px-4 pb-4">@foreach ($featured as $island)<div class="w-80 shrink-0 snap-start"><x-island-card :island="$island" /></div>@endforeach</div></section>
                @endif
                @break
            @case('near_you')
                <section class="mx-auto max-w-7xl px-4 pt-4 pb-16 sm:px-6" x-data="nearYou">
                    <h2 class="text-3xl font-bold">{{ __('Islands near you') }}</h2><div class="gold-rule mt-3"></div>
                    <button class="btn-ghost mt-6" x-show="state === 'idle' || state === 'denied'" @click="locate()">{{ __('Use my location') }}</button>
                    <p class="mt-4 text-sm" x-show="state === 'loading'" x-cloak>{{ __('Finding islands…') }}</p>
                    <p class="mt-4 text-sm" x-show="state === 'denied' || state === 'unsupported'" x-cloak>{{ __('We could not get your location. Browse by country instead.') }}</p>
                    <div class="mt-6" x-ref="results"></div>
                </section>
                @break
            @case('guides')
                @if ($guides->isNotEmpty())
                    <section class="mx-auto max-w-7xl px-4 py-20 sm:px-6"><h2 class="text-4xl font-bold" data-aos="fade-up">{{ __('Latest guides') }}</h2><div class="gold-rule mt-3"></div>
                        <div class="mt-8 grid gap-6 md:grid-cols-3">@foreach ($guides as $g)<a href="{{ route('guides.show', $g->slug) }}" class="card p-6" data-aos="fade-up"><h3 class="text-xl font-semibold">{{ $g->getTranslation('title', 'en') }}</h3><p class="mt-2 text-sm text-navy/70">{{ $g->meta_description }}</p></a>@endforeach</div></section>
                @endif
                @break
            @case('destinations')
                @if ($destinations->isNotEmpty())
                    <section class="bg-sand py-20"><div class="mx-auto max-w-7xl px-4 sm:px-6"><h2 class="text-4xl font-bold" data-aos="fade-up">{{ __('Trending destinations') }}</h2><div class="gold-rule mt-3"></div>
                        <div class="mt-8 grid grid-cols-2 gap-4 md:grid-cols-4">@foreach ($destinations as $c)
                            <a href="{{ route('islands.index', ['country' => $c->code]) }}" class="card p-6 text-center" data-aos="zoom-in"><span class="text-4xl">{{ $c->flag }}</span><p class="mt-2 font-semibold">{{ $c->name }}</p><p class="text-xs text-navy/70">{{ $c->islands_count }} islands</p></a>@endforeach</div></div></section>
                @endif
                @break
            @case('blocks')
                @if ($homeBlocks)@include('blocks.render', ['blocks' => $homeBlocks])@endif
                @break
            @case('how_it_works')
                <section class="mx-auto max-w-7xl px-4 py-20 sm:px-6"><h2 class="text-4xl font-bold" data-aos="fade-up">{{ __('How it works') }}</h2><div class="gold-rule mt-3"></div>
                    <ol class="mt-8 grid gap-6 md:grid-cols-3">@foreach (['Search' => 'Filter by country, price, size and ownership type.', 'Verify' => 'Review the ownership badge, documents and host verification.', 'Connect' => 'Send an enquiry or booking request. No payments are taken on this site.'] as $t => $d)
                        <li class="card p-8" data-aos="fade-up"><p class="font-display text-5xl text-gold-ink">{{ $loop->iteration }}</p><h3 class="mt-2 text-xl font-semibold">{{ $t }}</h3><p class="mt-2 text-sm text-navy/70">{{ $d }}</p></li>@endforeach</ol></section>
                @break
            @case('host_cta')
                <section class="bg-navy py-20 text-center text-white"><h2 class="text-4xl font-bold" data-aos="fade-up">{{ __('Own an island? List it with us.') }}</h2><p class="mx-auto mt-4 max-w-xl text-white/80">{{ __('Reach buyers and renters worldwide. Every listing is reviewed before it goes live.') }}</p>
                    <x-button variant="gold" :href="route('host.become')" class="mt-8">{{ __('Become a host') }}</x-button></section>
                @break
            @case('testimonials')
                @if ($testimonials->isNotEmpty())
                    <section class="mx-auto max-w-7xl px-4 py-20 sm:px-6"><h2 class="text-4xl font-bold" data-aos="fade-up">{{ __('What people say') }}</h2><div class="gold-rule mt-3"></div>
                        <div class="mt-8 grid gap-6 md:grid-cols-3">@foreach ($testimonials as $t)<figure class="card p-8" data-aos="fade-up"><blockquote>“{{ $t->quote }}”</blockquote><figcaption class="mt-4 text-sm font-semibold">{{ $t->author }} <span class="font-normal text-navy/70">{{ $t->role }}</span></figcaption></figure>@endforeach</div></section>
                @endif
                @break
        @endswitch
    @endforeach
</x-app-layout>
