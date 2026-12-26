@php
    $site = app(\App\Settings\SiteSettings::class);
    // Show well-known places before asking for anyone's location.
    $a = array_search('near_you', $sections, true);
    $b = array_search('destinations', $sections, true);
    if ($a !== false && $b !== false && $a < $b) {
        [$sections[$a], $sections[$b]] = [$sections[$b], $sections[$a]];
    }
@endphp
<x-app-layout title="{{ __('Private islands for sale and rent') }}" description="Buy or rent a private island anywhere in the world, with honest ownership information." :transparent="true" :image="$image">
    @foreach ($sections as $section)
        @switch($section)
            @case('hero')
                <section class="on-dark relative flex min-h-[40rem] items-end overflow-hidden bg-navy text-white lg:min-h-[44rem]">
                    @if ($heroVideo)<video class="absolute inset-0 h-full w-full object-cover" src="{{ $heroVideo }}" autoplay muted loop playsinline aria-hidden="true"></video>
                    @elseif ($site->hero_image)<img src="{{ $site->hero_image }}" alt="{{ $site->site_name }}" fetchpriority="high" class="absolute inset-0 h-full w-full object-cover">
                    @elseif ($heroIsland)<img src="{{ $heroIsland->getFirstMediaUrl('photos', 'hero') }}" alt="{{ $heroIsland->title }}" fetchpriority="high" class="absolute inset-0 h-full w-full object-cover">@endif
                    <div class="absolute inset-0 bg-navy/55" aria-hidden="true"></div>
                    <div class="relative mx-auto w-full max-w-7xl px-4 pb-10 pt-28 sm:px-6">
                        @php $ab = app(\App\Settings\PanelSettings::class); @endphp
                        @if ($ab->headline_test && $ab->headline_a && $ab->headline_b)
                            {{-- Headline test: each visitor keeps one of two headlines (chosen in the browser, so cached pages still work); enquiries remember which one they saw. --}}
                            <h1 class="max-w-2xl text-4xl leading-tight sm:text-5xl lg:text-6xl" x-data="{ v: null, init() { let m = document.cookie.match(/(?:^|; )hv=(a|b)/); this.v = m ? m[1] : (Math.random() < 0.5 ? 'a' : 'b'); if (!m) { document.cookie = 'hv=' + this.v + '; path=/; max-age=7776000; samesite=lax'; navigator.sendBeacon(@js(route('headline.seen')) + '?v=' + this.v) } } }"
                                x-text="v === 'b' ? @js($ab->headline_b) : @js($ab->headline_a)">{{ $ab->headline_a }}</h1>
                        @else
                        <h1 class="max-w-2xl text-4xl leading-tight sm:text-5xl lg:text-6xl">{{ $site->hero_title ?: __('Find an island of your own.') }}</h1>
                        @endif
                        <p class="mt-4 max-w-xl text-lg text-white">{{ $site->hero_subtitle ?: __('Buy or rent private islands worldwide, with honest ownership information.') }}</p>
                        @php
                            $modes = $hasRentals ? ['buy' => 'sale', 'rent' => 'rent'] : ['buy' => 'sale'];
                            $currency = \App\Support\Currency::current();
                            $round = fn ($n) => (int) round($n, -max(0, strlen((string) (int) $n) - 2));
                            // 5,000,000 reads as 5M, so a choice fits its box.
                            $short = fn ($v) => $v >= 1000000 ? rtrim(rtrim(number_format($v / 1000000, 1), '0'), '.').'M' : ($v >= 1000 ? rtrim(rtrim(number_format($v / 1000, 1), '0'), '.').'k' : number_format($v));
                            $priceChoices = [];
                            foreach (['buy' => [100000, 250000, 500000, 1000000, 5000000], 'rent' => [500, 1000, 2500, 5000]] as $m => $usd) {
                                $priceChoices[$m] = array_map(fn ($v) => $round(\App\Support\Currency::convert($v, 'USD', $currency)), $usd);
                            }
                            $pick = [];
                            foreach ($modes as $m => $listing) {
                                $pick[$m] = $searchCountries[$listing]->map(fn ($c) => ['code' => $c->code, 'name' => $c->name, 'n' => $c->live_count])->values()->all();
                            }
                            $words = ['all' => __('All countries'), 'search' => __('Search'), 'one' => __('Show 1 island'), 'many' => __('Show :n islands', ['n' => '__N__'])];
                        @endphp
                        <form id="hero-search" action="{{ route('islands.buy') }}" method="GET" x-data="heroSearch(@js($pick), @js(route('islands.count')), @js($words))" :action="mode === 'rent' ? '{{ route('islands.rent') }}' : '{{ route('islands.buy') }}'"
                              @change="changed()" @submit="remember()" class="mt-8 max-w-5xl scroll-mt-24 rounded-3xl bg-white p-3 text-navy shadow-2xl sm:p-4">
                            @if ($hasRentals)
                                <div class="mb-3 inline-flex gap-1 rounded-full bg-sand p-1">
                                    <button type="button" class="min-h-11 min-w-24 rounded-full px-6 text-sm font-semibold transition-colors" :class="mode==='buy' ? 'bg-navy text-white' : 'text-navy hover:bg-white'" :aria-pressed="mode==='buy'" @click="setMode('buy')">{{ __('Buy') }}</button>
                                    <button type="button" class="min-h-11 min-w-24 rounded-full px-6 text-sm font-semibold transition-colors" :class="mode==='rent' ? 'bg-navy text-white' : 'text-navy hover:bg-white'" :aria-pressed="mode==='rent'" @click="setMode('rent')">{{ __('Rent') }}</button>
                                </div>
                            @endif
                            <div class="grid gap-2 md:grid-cols-2 lg:grid-cols-[12rem_1fr_10rem_5rem_auto]">
                                <div class="relative border-b border-navy/15 px-3 pb-1 pt-2 transition-colors focus-within:border-teal-ink focus-within:ring-2 focus-within:ring-teal-ink/30 hover:bg-sand/40" @click.outside="open = false" @keydown.escape.stop="closeList()">
                                    <span class="block text-xs font-semibold text-navy/70" id="country-label">{{ __('Country') }}</span>
                                    <input type="hidden" name="country" :value="country">
                                    <button type="button" x-ref="trigger" class="flex min-h-11 w-full items-center justify-between gap-2 text-start text-base" aria-haspopup="listbox" :aria-expanded="open" aria-describedby="country-label" @click="open ? closeList() : openList()">
                                        <span class="truncate" x-text="chosen()">{{ __('All countries') }}</span><span aria-hidden="true">▾</span></button>
                                    <div x-show="open" x-cloak class="absolute bottom-full start-0 z-30 mb-2 w-72 max-w-[85vw] rounded-xl bg-white p-2 shadow-2xl ring-1 ring-navy/15">
                                        <input type="text" x-ref="filter" x-model="term" role="combobox" aria-controls="country-options" :aria-expanded="open" :aria-activedescendant="'country-' + at" autocomplete="off" placeholder="{{ __('Type a country') }}" aria-label="{{ __('Type a country') }}" class="field" @input="at = 0" @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)" @keydown.enter.prevent="choose(matches()[at])" @change.stop>
                                        <ul id="country-options" role="listbox" class="mt-2 max-h-64 overflow-y-auto">
                                            <template x-for="(c, i) in matches()" :key="c.code">
                                                <li :id="'country-' + i" role="option" :aria-selected="c.code === country" class="flex min-h-11 cursor-pointer items-center justify-between gap-3 rounded-lg px-3 text-sm" :class="i === at ? 'bg-sand font-semibold' : ''" @mouseenter="at = i" @click="choose(c)"><span x-text="c.name"></span><span class="text-navy/60" x-text="c.n || ''"></span></li>
                                            </template>
                                        </ul>
                                        <p x-show="! matches().length" class="px-3 py-2 text-sm text-navy/70">{{ __('No country matches') }}</p>
                                    </div>
                                </div>
                                <noscript><select name="country" class="field"><option value="">{{ __('All countries') }}</option>@foreach ($searchCountries['sale'] as $c)<option value="{{ $c->code }}">{{ $c->name }} ({{ $c->live_count }})</option>@endforeach</select></noscript>
                                <label class="border-b border-navy/15 px-3 pb-1 pt-2 transition-colors focus-within:border-teal-ink focus-within:ring-2 focus-within:ring-teal-ink/30 hover:bg-sand/40"><span class="block text-xs font-semibold text-navy/70">{{ __('Destination') }}</span><input name="q" x-model="q" @input.debounce.400ms="changed()" placeholder="{{ __('Destination, region or island') }}" class="block min-h-8 w-full border-0 bg-transparent p-0 text-base text-navy placeholder:text-navy/70 focus:ring-0 focus-visible:shadow-none focus-visible:outline-none"></label>
                                <label class="border-b border-navy/15 px-3 pb-1 pt-2 transition-colors focus-within:border-teal-ink focus-within:ring-2 focus-within:ring-teal-ink/30 hover:bg-sand/40" :class="more ? '' : 'max-md:hidden'"><span class="block text-xs font-semibold text-navy/70">{{ __('Max price') }} ({{ $currency }})</span>
                                    @foreach (array_keys($modes) as $m)
                                        <select name="max_price" x-model="price" class="block min-h-8 w-full border-0 bg-transparent p-0 text-base text-navy placeholder:text-navy/70 focus:ring-0 focus-visible:shadow-none focus-visible:outline-none cursor-pointer pe-6" x-show="mode === '{{ $m }}'" :disabled="mode !== '{{ $m }}'" @if ($m === 'rent') disabled x-cloak @endif>
                                            <option value="">{{ __('Any') }}</option>
                                            @foreach ($priceChoices[$m] as $v)<option value="{{ $v }}">{{ __('Under :price', ['price' => $short($v)]) }}</option>@endforeach
                                        </select>
                                    @endforeach
                                </label>
                                <label class="border-b border-navy/15 px-3 pb-1 pt-2 transition-colors focus-within:border-teal-ink focus-within:ring-2 focus-within:ring-teal-ink/30 hover:bg-sand/40" :class="more ? '' : 'max-md:hidden'"><span class="block text-xs font-semibold text-navy/70">{{ __('Min ha') }}</span><input name="min_ha" type="number" min="0" step="any" x-model="ha" placeholder="{{ __('Any') }}" class="block min-h-8 w-full border-0 bg-transparent p-0 text-base text-navy placeholder:text-navy/70 focus:ring-0 focus-visible:shadow-none focus-visible:outline-none"></label>
                                <button type="button" class="min-h-11 text-start text-sm font-semibold text-teal-ink underline md:hidden" x-show="! more" @click="more = true">{{ __('More options') }}</button>
                                <button class="btn-primary min-h-14 gap-2 whitespace-nowrap !rounded-xl !px-6 text-base md:col-span-2 lg:col-span-1"><svg viewBox="0 0 24 24" class="icon" aria-hidden="true"><path d="M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14zM21 21l-5-5"/></svg><span x-text="button()" aria-live="polite">{{ __('Search') }}</span></button>
                            </div>
                            @if ($hasRentals)
                                <div class="mt-2 grid gap-2 md:grid-cols-3" x-show="mode==='rent'" x-cloak>
                                    <label class="border-b border-navy/15 px-3 pb-1 pt-2 transition-colors focus-within:border-teal-ink focus-within:ring-2 focus-within:ring-teal-ink/30 hover:bg-sand/40"><span class="block text-xs font-semibold text-navy/70">{{ __('Check in') }}</span><input name="check_in" type="date" class="block min-h-8 w-full border-0 bg-transparent p-0 text-base text-navy placeholder:text-navy/70 focus:ring-0 focus-visible:shadow-none focus-visible:outline-none" :disabled="mode !== 'rent'" disabled></label>
                                    <label class="border-b border-navy/15 px-3 pb-1 pt-2 transition-colors focus-within:border-teal-ink focus-within:ring-2 focus-within:ring-teal-ink/30 hover:bg-sand/40"><span class="block text-xs font-semibold text-navy/70">{{ __('Check out') }}</span><input name="check_out" type="date" class="block min-h-8 w-full border-0 bg-transparent p-0 text-base text-navy placeholder:text-navy/70 focus:ring-0 focus-visible:shadow-none focus-visible:outline-none" :disabled="mode !== 'rent'" disabled></label>
                                    <label class="border-b border-navy/15 px-3 pb-1 pt-2 transition-colors focus-within:border-teal-ink focus-within:ring-2 focus-within:ring-teal-ink/30 hover:bg-sand/40"><span class="block text-xs font-semibold text-navy/70">{{ __('Guests') }}</span><input name="guests" type="number" min="1" placeholder="{{ __('Any') }}" class="block min-h-8 w-full border-0 bg-transparent p-0 text-base text-navy placeholder:text-navy/70 focus:ring-0 focus-visible:shadow-none focus-visible:outline-none" :disabled="mode !== 'rent'" disabled></label>
                                </div>
                            @endif
                        </form>
                        <div class="mt-4 flex flex-wrap gap-2">
                            @foreach ([__('Tropical') => ['island_type' => 'ocean'], __('Lake') => ['island_type' => 'lake'], __('Under $100k') => ['max_price' => 100000], __('Luxury') => ['min_price' => 1000000], __('Rent for a week') => 'rent'] as $label => $q)
                                @continue($q === 'rent' && ! $hasRentals)
                                <a href="{{ $q === 'rent' ? route('islands.rent') : route('islands.buy', $q) }}" class="inline-flex min-h-11 items-center rounded-lg border border-white/50 bg-navy/40 px-4 text-sm text-white hover:bg-white hover:text-navy">{{ $label }}</a>
                            @endforeach
                        </div>
                        @if ($heroIsland && ! $heroVideo && ! $site->hero_image)<a href="{{ route('islands.show', $heroIsland->slug) }}" class="mt-4 inline-flex min-h-11 items-center text-xs text-white underline">{{ __('Photo') }}: {{ $heroIsland->getTranslation('title', 'en') }}</a>@endif
                    </div>
                </section>
                <div x-data="{ show: false }" x-init="const hero = document.getElementById('hero-search'); hero && new IntersectionObserver(([e]) => show = ! e.isIntersecting && e.boundingClientRect.top < 0).observe(hero)">
                    <div x-show="show" x-cloak x-transition.opacity class="fixed inset-x-0 top-14 z-30 hidden border-b border-navy/10 bg-white/95 py-2 shadow-md backdrop-blur md:block">
                        <form action="{{ route('islands.buy') }}" method="GET" class="mx-auto flex max-w-4xl gap-2 px-4" role="search" aria-label="{{ __('Search islands') }}">
                            <select name="country" class="field w-56 flex-none" aria-label="{{ __('Country') }}"><option value="">{{ __('All countries') }}</option>@foreach ($searchCountries['sale'] as $c)<option value="{{ $c->code }}">{{ $c->name }} ({{ $c->live_count }})</option>@endforeach</select>
                            <input name="q" class="field min-w-0 flex-1" placeholder="{{ __('Destination, region or island') }}" aria-label="{{ __('Destination') }}">
                            <button class="btn-primary">{{ __('Search') }}</button></form></div>
                    <a x-show="show" x-cloak href="#hero-search" class="btn-primary fixed bottom-4 start-4 z-30 shadow-xl md:hidden">{{ __('Search islands') }}</a>
                </div>
                <section class="border-b border-navy/10 bg-white" aria-label="{{ __('Describe the island you want') }}">
                    <form action="{{ route('islands.ask') }}" method="GET" class="mx-auto flex max-w-4xl flex-wrap items-center gap-2 px-4 py-4 sm:flex-nowrap" role="search">
                        <label for="ask" class="text-sm font-semibold sm:whitespace-nowrap">{{ __('Or just describe it:') }}</label>
                        <input id="ask" name="ask" maxlength="200" class="field min-w-0 flex-1" placeholder="{{ __('e.g. island under 2 million in Belize with a dock') }}">
                        <button class="btn-ghost">{{ __('Find islands') }}</button>
                    </form>
                </section>
                <section class="border-b border-navy/10 bg-sand/60" aria-label="{{ __('How we keep buyers safe') }}">
                    <ul class="mx-auto grid max-w-7xl gap-5 px-4 py-6 text-sm sm:px-6 md:grid-cols-3 md:gap-8">
                        <li class="flex gap-3"><svg viewBox="0 0 24 24" class="icon mt-0.5 h-6 w-6 flex-none text-teal-ink" aria-hidden="true"><path d="M12 3l8 3v6c0 4.5-3.2 8-8 9-4.8-1-8-4.5-8-9V6zM9 9l6 6M15 9l-6 6"/></svg><span><strong class="block">{{ __('No payments taken here') }}</strong><span class="text-navy/70">{{ __('You agree terms directly with the owner. Never pay a deposit before the title is checked.') }}</span></span></li>
                        <li class="flex gap-3"><svg viewBox="0 0 24 24" class="icon mt-0.5 h-6 w-6 flex-none text-teal-ink" aria-hidden="true"><path d="M7 3h7l5 5v13H7zM14 3v5h5M10 13h6M10 17h6"/></svg><span><a href="{{ url('/guides/can-foreigners-buy-an-island') }}" class="block font-bold underline decoration-gold">{{ __('Ownership guide') }}</a><span class="text-navy/70">{{ __('Can foreigners buy an island? Freehold, leasehold and title types explained.') }}</span></span></li>
                        <li class="flex gap-3"><svg viewBox="0 0 24 24" class="icon mt-0.5 h-6 w-6 flex-none text-teal-ink" aria-hidden="true"><path d="M12 3l8 3v6c0 4.5-3.2 8-8 9-4.8-1-8-4.5-8-9V6zM8.5 12l2.5 2.5 4.5-5"/></svg><span><a href="{{ url('/how-we-verify') }}" class="block font-bold underline decoration-gold">{{ __('How we verify') }}</a><span class="text-navy/70">{{ __('See which documents and checks stand behind each badge.') }}</span></span></li>
                    </ul>
                </section>
                @if ($stats['Islands'] > 0)
                <section class="border-b border-navy/10 bg-white py-8"><dl class="mx-auto grid max-w-5xl grid-cols-3 gap-4 px-4 text-center">
                    @foreach ($stats as $label => $n)<div class="flex flex-col-reverse"><dt class="text-sm text-navy/70">{{ __($label) }}</dt><dd class="font-display text-3xl font-semibold tabular-nums md:text-4xl">{{ number_format($n) }}</dd></div>@endforeach
                </dl></section>
                @endif
                @break
            @case('island_of_week')
                @if ($weekIsland)
                    <section class="mx-auto max-w-7xl px-4 py-10 sm:px-6" aria-label="{{ __('Island of the week') }}">
                        <h2 class="text-2xl font-semibold">{{ __('Island of the week') }}</h2><div class="gold-rule my-3"></div>
                        <div class="max-w-xl"><x-island-card :island="$weekIsland" :level="2" /></div>
                    </section>
                @endif
                @break
            @case('featured')
                @php $few = $featured->count() < 3; @endphp
                @if ($few && ($featured->isNotEmpty() || $justListed->isNotEmpty()))
                    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16"><h2 class="text-3xl">{{ $featured->contains(fn ($i) => $i->is_featured || ! empty($i->plan_featured)) ? __('Featured and just listed') : __('Just listed') }}</h2><div class="gold-rule mt-3"></div>
                        <x-verify-note class="mt-2" />
                        <div class="mt-8 flex snap-x gap-4 overflow-x-auto pb-2 max-sm:[&>*]:w-4/5 max-sm:[&>*]:shrink-0 max-sm:[&>*]:snap-start sm:grid sm:gap-6 sm:pb-0 sm:grid-cols-2 lg:grid-cols-4">@foreach ($featured->concat($justListed->reject(fn ($i) => $featured->contains('id', $i->id)))->take(4) as $island)<x-island-card :island="$island" />@endforeach</div></section>
                @elseif ($featured->isNotEmpty())
                    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16"><h2 class="text-3xl">{{ __('Featured islands') }}</h2><div class="gold-rule mt-3"></div>
                        <div class="-mx-4 mt-8 flex snap-x gap-6 overflow-x-auto px-4 pb-4">@foreach ($featured as $island)<div class="w-80 shrink-0 snap-start"><x-island-card :island="$island" /></div>@endforeach</div></section>
                @endif
                @if (! $few && $justListed->isNotEmpty())
                    <section class="mx-auto max-w-7xl px-4 pb-16 sm:px-6"><h2 class="text-3xl">{{ __('Just listed') }}</h2><div class="gold-rule mt-3"></div>
                        <div class="mt-8 flex snap-x gap-4 overflow-x-auto pb-2 max-sm:[&>*]:w-4/5 max-sm:[&>*]:shrink-0 max-sm:[&>*]:snap-start sm:grid sm:gap-6 sm:pb-0 sm:grid-cols-2 lg:grid-cols-4">@foreach ($justListed as $island)<x-island-card :island="$island" />@endforeach</div></section>
                @endif
                @break
            @case('near_you')
                <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6" x-data="nearYou">
                    <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-sand p-6"><div><h2 class="text-2xl">{{ __('Islands near you') }}</h2><p class="mt-1 text-sm text-navy/70">{{ __('See the listings closest to where you are.') }}</p></div>
                        <button class="btn-primary" x-show="state === 'idle' || state === 'denied' || state === 'error'" @click="locate()">{{ __('Use my location') }}</button></div>
                    <div class="mt-4 grid gap-4 sm:grid-cols-3" x-show="state === 'loading'" x-cloak role="status"><span class="sr-only">{{ __('Finding islands…') }}</span>@for ($i = 0; $i < 3; $i++)<div class="skeleton h-48"></div>@endfor</div>
                    <p class="mt-4 text-sm" x-show="state === 'denied' || state === 'unsupported'" x-cloak role="status">{{ __('We could not get your location. Browse by country instead.') }}</p>
                    <p class="mt-4 text-sm text-danger" x-show="state === 'error'" x-cloak role="alert">{{ __('We could not load islands. Please try again.') }}</p>
                    <div class="mt-6" x-ref="results"></div>
                </section>
                @break
            @case('guides')
                @if ($guides->isNotEmpty())
                    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16"><h2 class="text-3xl">{{ __('Latest guides') }}</h2><div class="gold-rule mt-3"></div>
                        <div class="mt-8 flex snap-x gap-4 overflow-x-auto pb-2 max-sm:[&>*]:w-4/5 max-sm:[&>*]:shrink-0 max-sm:[&>*]:snap-start sm:grid sm:gap-6 sm:pb-0 md:grid-cols-3">@foreach ($guides as $g)<a href="{{ route('guides.show', $g->slug) }}" class="card flex flex-col p-6"><p class="eyebrow">{{ __('Guide') }}</p><h3 class="mt-2 text-xl font-semibold">{{ $g->getTranslation('title', 'en') }}</h3><p class="mt-2 text-sm text-navy/70">{{ $g->meta_description }}</p><span class="card-more mt-auto pt-4">{{ __('Read the guide') }}</span></a>@endforeach</div></section>
                @endif
                                @if ($news->isNotEmpty())
                    <section class="mx-auto max-w-7xl px-4 pb-12 sm:px-6 sm:pb-16"><h2 class="text-3xl">{{ __('Latest news') }}</h2><div class="gold-rule mt-3"></div>
                        <div class="mt-8 flex snap-x gap-4 overflow-x-auto pb-2 max-sm:[&>*]:w-4/5 max-sm:[&>*]:shrink-0 max-sm:[&>*]:snap-start sm:grid sm:gap-6 sm:pb-0 md:grid-cols-3">@foreach ($news as $n)<a href="{{ route('news.show', $n->slug) }}" class="card flex flex-col p-6"><p class="eyebrow">{{ $n->created_at?->format('j M Y') }}</p><h3 class="mt-2 text-xl font-semibold">{{ $n->getTranslation('title', 'en') }}</h3><p class="mt-2 text-sm text-navy/70">{{ $n->meta_description }}</p><span class="card-more mt-auto pt-4">{{ __('Read more') }}</span></a>@endforeach</div></section>
                @endif
                @break
            @case('destinations')
                @if ($destinations->isNotEmpty())
                    <section class="bg-sand py-16"><div class="mx-auto max-w-7xl px-4 sm:px-6"><h2 class="text-3xl">{{ __('Trending destinations') }}</h2><div class="gold-rule mt-3"></div>
                        <div class="mt-8 grid grid-cols-2 gap-4 md:grid-cols-4">@foreach ($destinations as $c)
                            <a href="{{ route('countries.show', strtolower($c->code)) }}" class="dest">@if ($destinationPhotos[$c->code] ?? null)<img src="{{ $destinationPhotos[$c->code]['card'] }}" srcset="{{ $destinationPhotos[$c->code]['thumb'] }} 400w, {{ $destinationPhotos[$c->code]['card'] }} 800w" sizes="(min-width: 768px) 25vw, 50vw" width="800" height="600" alt="" loading="lazy" decoding="async">@endif<span class="dest-text"><span class="dest-name block">{{ $c->name }}</span><span class="dest-count block">{{ $c->islands_count }} {{ __('islands') }}</span></span></a>@endforeach</div></div></section>
                @endif
                @break
            @case('blocks')
                @if ($homeBlocks)@include('blocks.render', ['blocks' => $homeBlocks])@endif
                @break
            @case('how_it_works')
                <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16"><h2 class="text-3xl">{{ __('How it works') }}</h2><div class="gold-rule mt-3"></div>
                    <ol class="mt-8 grid gap-6 md:grid-cols-3">@foreach (['Search' => ['Filter by country, price, size and ownership type.', 'M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14zM21 21l-5-5'], 'Verify' => ['Review the ownership badge, documents and host verification.', 'M12 3l8 3v6c0 4.5-3.2 8-8 9-4.8-1-8-4.5-8-9V6zM8.5 12l2.5 2.5 4.5-5'], 'Connect' => ['Send an enquiry or booking request. No payments are taken on this site.', 'M4 5h16v11H9l-5 4zM8 9h8M8 12h5']] as $t => [$d, $icon])
                        <li class="card p-6"><div class="flex items-center gap-3"><span class="flex h-12 w-12 flex-none items-center justify-center rounded-full bg-navy text-white"><svg viewBox="0 0 24 24" class="icon h-6 w-6" aria-hidden="true"><path d="{{ $icon }}"/></svg></span><p class="eyebrow">{{ __('Step') }} {{ $loop->iteration }}</p></div><h3 class="mt-4 text-xl font-semibold">{{ __($t) }}</h3><p class="mt-2 text-sm text-navy/70">{{ __($d) }}</p></li>@endforeach</ol></section>
                @break
            @case('host_cta')
                <section class="on-dark bg-navy px-4 py-16 text-center text-white"><h2 class="text-3xl">{{ $site->host_cta_title ?: __('Own an island? List it with us.') }}</h2><p class="mx-auto mt-4 max-w-xl text-white/80">{{ $site->host_cta_text ?: __('Reach buyers and renters worldwide. Every listing is reviewed before it goes live.') }}</p>
                    <x-button variant="gold" :href="route('host.become')" class="mt-8">{{ __('Become a host') }}</x-button></section>
                @break
            @case('testimonials')
                @if ($testimonials->isNotEmpty())
                    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16"><h2 class="text-3xl">{{ __('What people say') }}</h2><div class="gold-rule mt-3"></div>
                        <div class="mt-8 flex snap-x gap-4 overflow-x-auto pb-2 max-sm:[&>*]:w-4/5 max-sm:[&>*]:shrink-0 max-sm:[&>*]:snap-start sm:grid sm:gap-6 sm:pb-0 md:grid-cols-3">@foreach ($testimonials as $t)<figure class="card p-8"><blockquote>“{{ $t->quote }}”</blockquote><figcaption class="mt-4 text-sm font-semibold">{{ $t->author }} <span class="font-normal text-navy/70">{{ $t->role }}</span></figcaption></figure>@endforeach</div></section>
                @endif
                @break
        @endswitch
    @endforeach
</x-app-layout>
