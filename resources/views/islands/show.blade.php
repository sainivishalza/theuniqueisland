@php
    use App\Support\Currency;
    $title = $island->getTranslation('title', 'en');
    $photos = $island->getMedia('photos');
    $isRent = in_array($island->listing_type, ['rent', 'both']);
    $isSale = in_array($island->listing_type, ['sale', 'both']);
    $embed = \App\Support\VideoEmbed::embedUrl($island->video_url);
    $cuts = $island->priceChanges->where('created_at', '>=', now()->subDays(\App\Models\Island::PRICE_DROP_DAYS))->filter(fn ($c) => (float) $c->new_price < (float) $c->old_price);
    $site = app(\App\Settings\SiteSettings::class);
    $panelSettings = app(\App\Settings\PanelSettings::class);
    $blocked = $island->availability->map(fn ($a) => ['from' => $a->date_from->toDateString(), 'to' => $a->date_to->toDateString()])->values();
    $nightly = $island->rent_price_night ? round(Currency::convert((float) $island->rent_price_night, $island->rent_currency)) : 0;
    $labels = \App\Support\IslandVocab::AMENITIES;
    $ownership = \App\Support\IslandVocab::OWNERSHIP_NOTES[$island->ownership_type] ?? null;
    $schema = array_filter([
        '@context' => 'https://schema.org', '@type' => 'RealEstateListing', 'name' => $title, 'url' => route('islands.show', $island->slug),
        'description' => strip_tags((string) $island->getTranslation('description', 'en')),
        'image' => $photos->map(fn ($m) => url($m->getUrl('hero')))->all() ?: null,
        'datePosted' => $island->published_at?->toDateString(),
        'about' => array_filter(['@type' => 'Place', 'name' => $title,
            'geo' => $island->lat && ! $island->pin_approximate ? ['@type' => 'GeoCoordinates', 'latitude' => (float) $island->lat, 'longitude' => (float) $island->lng] : null,
            'address' => array_filter(['@type' => 'PostalAddress', 'addressRegion' => $island->region, 'addressCountry' => $island->country_code]),
            'containedInPlace' => $island->country ? ['@type' => 'Country', 'name' => $island->country->name] : null]),
        'contentLocation' => $island->country ? ['@type' => 'Place', 'address' => array_filter(['@type' => 'PostalAddress', 'addressCountry' => $island->country_code, 'addressRegion' => $island->region])] : null,
        'offers' => ! ($island->sale_price || $island->rent_price_night) ? null : array_filter(['@type' => 'Offer', 'price' => $island->sale_price ?? $island->rent_price_night, 'priceCurrency' => $island->sale_price ? $island->sale_currency : $island->rent_currency, 'availability' => 'https://schema.org/InStock', 'url' => route('islands.show', $island->slug)]),
        'aggregateRating' => $island->reviews->isNotEmpty() ? ['@type' => 'AggregateRating', 'ratingValue' => round($island->reviews->avg('rating'), 1), 'reviewCount' => $island->reviews->count(), 'bestRating' => 5, 'worstRating' => 1] : null,
        'breadcrumb' => ['@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => $island->country?->name ?? 'Islands', 'item' => $island->status === 'live' ? route('countries.show', strtolower($island->country_code)) : route('islands.index', ['country' => $island->country_code])],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $title],
        ]],
    ]);
@endphp
<x-app-layout :title="$island->meta_title ?: $title" :description="$island->meta_description ?: \Illuminate\Support\Str::limit(strip_tags((string) $island->getTranslation('description', 'en')), 155)" :schema="$schema" :image="$photos->first()?->getUrl('hero')" :preload="$photos->first()?->getUrl('card')" :preload-srcset="$photos->first() ? $photos->first()->getUrl('thumb').' 400w, '.$photos->first()->getUrl('card').' 800w, '.$photos->first()->getUrl('hero').' '.app(\App\Settings\SiteSettings::class)->photo_max_width.'w' : null">
    <div x-data x-init="$store.recent.add({ slug: '{{ $island->slug }}', title: @js($island->getTranslation('title', 'en')) })" hidden></div>
    <div class="mx-auto max-w-7xl px-4 py-8 pb-24 sm:px-6 lg:pb-8" x-data="gallery" x-init="navigator.sendBeacon('{{ route('islands.view', $island->slug) }}', new URLSearchParams({ _token: document.querySelector('meta[name=csrf-token]').content }))">
        <nav aria-label="{{ __('Breadcrumb') }}" class="text-xs text-navy/70 -my-3 [&_a]:inline-block [&_a]:py-3.5">
            <a href="{{ route('home') }}">{{ __('Home') }}</a> / <a href="{{ $island->status === 'live' ? route('countries.show', strtolower($island->country_code)) : route('islands.index', ['country' => $island->country_code]) }}">{{ $island->country?->name }}</a> / {{ $title }}</nav>

        <div class="gallery-grid mt-4 grid gap-2 overflow-hidden rounded-2xl sm:grid-cols-4 sm:grid-rows-2 sm:h-[28rem]">
            @if (($tour['video']['type'] ?? null) === 'file')
                <div id="video" x-data="lazyVideo" class="relative overflow-hidden bg-navy sm:row-span-2 {{ $photos->isEmpty() ? 'sm:col-span-4' : 'sm:col-span-2' }}">
                    <video x-ref="video" src="{{ $island->video_url }}" poster="{{ $photos->first()?->getUrl('card') }}" preload="none" muted loop playsinline class="h-full min-h-64 w-full object-cover" aria-label="{{ __('Video of') }} {{ $title }}">@if ($cc = $island->getFirstMediaUrl('captions'))<track kind="captions" src="{{ $cc }}" srclang="en" label="English" default>@endif</video>
                    <button type="button" x-on:click="toggle()" class="absolute bottom-3 right-3 flex h-11 w-11 items-center justify-center rounded-full bg-navy/70 text-white" x-bind:aria-label="playing ? '{{ __('Pause video') }}' : '{{ __('Play the video') }}'"><span aria-hidden="true" x-text="playing ? '❚❚' : '▶'">▶</span></button>
                </div>
            @endif
            @forelse (($tour['video']['type'] ?? null) === 'file' ? $photos->take(4) : $photos->take(5) as $i => $photo)
                <a href="{{ $photo->getUrl('hero') }}" hx-boost="false" data-thumb="{{ $photo->getUrl('thumb') }}" class="glightbox {{ $photos->count() === 1 ? (($tour['video']['type'] ?? null) === 'file' ? 'sm:col-span-2 sm:row-span-2' : 'sm:col-span-4 sm:row-span-2') : ($i === 0 && ($tour['video']['type'] ?? null) !== 'file' ? 'sm:col-span-2 sm:row-span-2' : '') }}{{ $i > 0 && $photos->count() === 3 ? ' sm:row-span-2' : '' }}{{ $i > 0 && $photos->count() === 2 ? ' sm:col-span-2 sm:row-span-2' : '' }} overflow-hidden"><img {!! $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' !!} decoding="async" width="800" height="600" src="{{ $photo->getUrl('card') }}" srcset="{{ $photo->getUrl('thumb') }} 400w, {{ $photo->getUrl('card') }} 800w, {{ $photo->getUrl('hero') }} 1600w" sizes="{{ $i === 0 ? '(min-width: 640px) 50vw, 100vw' : '25vw' }}" alt="{{ $photo->getCustomProperty('alt') ?: $title }}" class="aspect-[4/3] h-full w-full object-cover sm:aspect-auto"></a>
            @empty
                @if (($tour['video']['type'] ?? null) !== 'file')
                <x-island-media :island="$island" conversion="hero" :priority="true" class="min-h-64 sm:col-span-4 sm:row-span-2 h-full w-full" />
                @endif
            @endforelse
            @foreach ($photos->slice(($tour['video']['type'] ?? null) === 'file' ? 4 : 5) as $photo)
                <a href="{{ $photo->getUrl('hero') }}" hx-boost="false" data-thumb="{{ $photo->getUrl('thumb') }}" class="glightbox hidden" tabindex="-1" aria-hidden="true"></a>
            @endforeach
        </div>
        @if ($photos->count() > 1)<p class="mt-2 text-end"><button type="button" data-gallery-start class="inline-flex min-h-11 items-center gap-2 rounded-full bg-sand px-4 text-sm font-semibold transition-colors hover:bg-navy hover:text-white"><svg viewBox="0 0 24 24" class="icon" aria-hidden="true"><path d="M4 5h16v14H4zM4 15l5-5 4 4 3-3 4 4"/></svg>{{ __('View all :n photos', ['n' => $photos->count()]) }}</button></p>@endif

        @if (! empty($fit) && ($fit['met'] || $fit['missed']))
            <section class="mt-4 rounded-2xl border border-navy/15 p-4 text-sm" aria-label="Your fit"><p class="font-semibold">{{ $fit['score'] }}% of your wishes</p>
                @if ($fit['met'])<p class="text-success">Fits: {{ implode(', ', $fit['met']) }}</p>@endif
                @if ($fit['missed'])<p class="text-navy/70">Does not fit or not stated: {{ implode(', ', $fit['missed']) }}</p>@endif</section>
        @endif

        @include('islands.partials.experience')
        @php
            $credit = ['owner' => __('Photos supplied by the owner.'), 'broker_feed' => __('Photos supplied by the broker.'), 'licensed_stock' => __('Photos are licensed stock pictures.')][$island->asset_source] ?? null;
        @endphp
        @if ($credit && $island->getFirstMedia('photos'))<p class="mt-2 text-xs text-navy/70">{{ $credit }}</p>@endif

        <div class="mt-8 grid gap-10 lg:grid-cols-[1fr_24rem]">
            <div>
                <p class="text-sm font-semibold uppercase tracking-wide text-teal-ink">{{ $island->region }}{{ $island->region ? ', ' : '' }}{{ $island->country?->name }}</p>
                <h1 class="mt-1 text-4xl font-bold md:text-5xl">{{ $title }}</h1>
                <p dir="auto" class="mt-2 text-lg text-navy/70">{{ $island->getTranslation('tagline', 'en') }}</p>
                <p class="mt-3 font-display text-3xl font-semibold tabular-nums lg:hidden">@if ($isSale && $island->sale_price){{ Currency::format((float) $island->sale_price, $island->sale_currency) }}@elseif ($isRent && $island->rent_price_night){{ __(':price / night', ['price' => Currency::format((float) $island->rent_price_night, $island->rent_currency)]) }}@else<span class="text-lg text-navy/70">{{ __('Price on request') }}</span>@endif</p>
                @php $heldAs = \App\Support\IslandVocab::OWNERSHIP_NOTES[$island->ownership_type][0] ?? null; @endphp
                <ul class="mt-4 flex flex-wrap gap-2 text-sm" aria-label="{{ __('At a glance') }}">
                    @if ($heldAs)<li class="inline-flex items-center gap-2 rounded-full bg-sand px-4 py-2 font-semibold"><svg viewBox="0 0 24 24" class="icon" aria-hidden="true"><path d="M7 3h7l5 5v13H7zM14 3v5h5M10 13h6M10 17h6"/></svg>{{ __($heldAs) }}</li>@endif
                    @if ($island->is_demo)<li class="inline-flex items-center rounded-full border border-dashed border-navy/40 px-4 py-2 font-semibold text-navy">{{ __('Demo listing') }}</li>@endif
                    <li class="inline-flex items-center gap-2 rounded-full px-4 py-2 font-semibold {{ $island->is_verified ? 'bg-success-surface text-success' : 'bg-sand text-navy/80' }}"><svg viewBox="0 0 24 24" class="icon" aria-hidden="true"><path d="M12 3l8 3v6c0 4.5-3.2 8-8 9-4.8-1-8-4.5-8-9V6zM8.5 12l2.5 2.5 4.5-5"/></svg>@if ($island->is_verified)<a href="{{ route('how-we-verify') }}" title="{{ __('What does Verified mean?') }}" class="-my-3 py-3 underline">{{ __('Verified listing') }}</a>@else{{ __('Not yet verified') }}@endif</li>
                    @if ($island->area_ha)<li class="inline-flex items-center gap-2 rounded-full bg-sand px-4 py-2 font-semibold"><svg viewBox="0 0 24 24" class="icon" aria-hidden="true"><path d="M4 4h16v16H4zM4 9h16M9 4v16"/></svg><bdi dir="ltr">{{ \App\Support\Area::format($island->area_ha) }}</bdi></li>@endif
                </ul>
                @php
                    $airport = $island->nearest_airport ? $island->nearest_airport.($island->airport_distance_km ? ', '.(float) $island->airport_distance_km.' km' : '') : null;
                    $perHa = $island->pricePerHectare();
                    $facts = array_filter([__('Country') => $island->country?->name, __('Island type') => $island->island_type ? __(ucfirst($island->island_type)) : null, __('Nearest airport') => $airport, __('Price per hectare') => $perHa ? \App\Support\Currency::format($perHa, $island->sale_currency) : null]);
                @endphp
                @if ($facts)<dl class="mt-4 grid grid-cols-2 gap-x-6 gap-y-3 rounded-2xl bg-sand p-4 text-sm sm:grid-cols-3" aria-label="{{ __('Key facts') }}">@foreach ($facts as $k => $v)<div><dt class="text-xs font-semibold text-navy/70">{{ $k }}</dt><dd class="mt-0.5 font-semibold">{{ $v }}</dd></div>@endforeach</dl>@endif
                
                <div class="mt-4 flex flex-wrap items-center gap-3">
                    @if ($island->site_visited_on)<x-badge class="!bg-teal-ink !text-white" title="{{ __('Our team visited or independently confirmed the island on this date') }}">Site visited {{ $island->site_visited_on->format('M Y') }}</x-badge>@endif
                    @auth @include('islands.partials.favourite', ['island' => $island, 'favourited' => auth()->user()->favourites()->whereKey($island->id)->exists()])
                    @else <a href="{{ route('login') }}" class="btn-ghost !py-2">{{ __('Save') }}</a> @endauth
                    <button x-data type="button" class="btn-ghost !py-2" @click="navigator.share ? navigator.share({ title: @js($title), url: location.href }) : navigator.clipboard.writeText(location.href)">{{ __('Share') }}</button>
                    @if ($site->whatsapp)<a href="https://wa.me/{{ preg_replace('/\D/', '', $site->whatsapp) }}?text={{ urlencode('Hello, I am interested in '.$title) }}" class="btn-ghost !py-2" rel="noopener" target="_blank">{{ __('WhatsApp') }}</a>@endif
                    <a href="https://wa.me/?text={{ urlencode($title.' '.route('islands.show', $island->slug)) }}" class="btn-ghost !py-2" rel="noopener" target="_blank">{{ __('Share on WhatsApp') }}</a>
                </div>
                @if ($panelSettings->viewers_now)
                    <p x-data="{ n: 0, check() { fetch(@js(route('islands.viewers', $island->slug)), { headers: { Accept: 'application/json' } }).then(r => r.ok ? r.json() : { count: 0 }).then(d => this.n = d.count).catch(() => {}) } }"
                       x-init="check(); setInterval(() => document.hidden || check(), 30000)" x-show="n >= 2" x-cloak class="mt-3 text-sm text-navy/70" role="status" x-text="@js(__(':n people are looking at this island now')).replace(':n', n)"></p>
                @endif

                @if ($island->bedrooms || $island->max_guests || $island->nearest_city || $island->distance_to_city_km)<dl class="mt-8 grid grid-cols-2 gap-4 rounded-2xl bg-sand p-6 sm:grid-cols-4">
                    @foreach ([['Bedrooms', $island->bedrooms], ['Max guests', $island->max_guests], ['Nearest city', $island->nearest_city], ['Distance', $island->distance_to_city_km ? $island->distance_to_city_km.' km' : null]] as [$k, $v])
                        @if ($v)<div><dt class="text-xs uppercase tracking-wide text-navy/70">{{ $k }}</dt><dd class="font-semibold">{{ $v }}</dd></div>@endif
                    @endforeach
                </dl>@endif

                @if ($ownership)
                    <div class="mt-8 rounded-2xl border border-gold/50 bg-gold/10 p-6">
                        <p class="font-semibold"><span class="badge">{{ __('Ownership') }}</span> {{ __($ownership[0]) }}{{ $island->lease_years ? ' ('.$island->lease_years.' years)' : '' }}</p>
                        <p class="mt-2 text-sm">{{ __($ownership[1]) }}</p>
                        <p class="mt-3 flex gap-2 border-t border-navy/10 pt-3 text-sm"><svg viewBox="0 0 24 24" class="icon text-teal-ink" aria-hidden="true"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6zM12 8v5M12 16h.01"/></svg><span>{{ __('Never pay a deposit before verifying title. This site does not take payments or deposits.') }} <a class="underline" href="{{ route('guides.show', 'how-to-pay-safely') }}">{{ __('How to pay safely for an island') }}</a></span></p>
                        <p class="mt-3 flex flex-wrap gap-4 text-sm font-semibold"><a class="inline-flex min-h-11 items-center underline" href="{{ route('islands.passport', $island->slug) }}">{{ __('Ownership passport') }}</a><a class="inline-flex min-h-11 items-center underline" href="{{ route('due-diligence', ['island' => $island->slug]) }}">{{ __('Buyer checklist') }}</a></p>
                        <p class="flex flex-wrap gap-4 text-sm"><a class="inline-flex min-h-11 items-center underline" href="{{ route('islands.access', $island->slug) }}">{{ __('Access and infrastructure') }}</a><a class="inline-flex min-h-11 items-center underline" href="{{ route('islands.brochure', $island->slug) }}">{{ __('Brochure (PDF)') }}</a><a class="inline-flex min-h-11 items-center underline" href="{{ config('agent.viewing_on_island_page', true) ? '#viewing' : url('/contact').'?topic=walkthrough' }}">{{ __('Ask for a live walkthrough') }}</a><a class="inline-flex min-h-11 items-center underline" href="{{ url('/contact') }}?topic=consultation">{{ __('Book a consultation') }}</a><a class="inline-flex min-h-11 items-center underline" href="{{ config('agent.viewing_on_island_page', true) ? '#viewing' : url('/contact').'?topic=trip' }}">{{ __('Plan a visit') }}</a></p>
                        @if ($island->rent_to_buy)<p class="text-sm font-semibold">{{ __('The host is open to renting first and buying later.') }}</p>@endif
                        @auth<form method="POST" action="{{ route('documents.request', $island->slug) }}" hx-boost="false">@csrf<button class="btn-ghost">{{ __('Ask to see the ownership documents') }}</button></form>
                        @else<p class="text-sm"><a class="underline" href="{{ route('login') }}">{{ __('Log in') }}</a> {{ __('to ask for the ownership documents.') }}</p>@endauth
                        @if ($island->lat && $island->lng)<div class="mt-2 text-xs text-navy/70"><p>{{ __('Check this place yourself in public sources. We publish no risk score of our own.') }}</p>
                            <p class="mt-1 flex flex-wrap gap-4">@foreach ([__('Natural hazards (ThinkHazard)') => 'https://thinkhazard.org/en/', __('Satellite imagery over time (NASA)') => 'https://worldview.earthdata.nasa.gov/?v='.($island->lng - 1).','.($island->lat - 1).','.($island->lng + 1).','.($island->lat + 1), __('Reef maps (Allen Coral Atlas)') => 'https://allencoralatlas.org/atlas/', __('Past storm tracks (NOAA)') => 'https://coast.noaa.gov/hurricanes/'] as $label => $url)<a class="inline-flex min-h-11 items-center underline" href="{{ $url }}" target="_blank" rel="noopener nofollow">{{ $label }}</a>@endforeach</p></div>@endif
                    </div>
                @endif

                <section class="mt-8"><h2 class="text-2xl font-semibold">{{ __('About this island') }}</h2><div class="gold-rule my-3"></div>
                    <div x-data="{ more: false }" class="relative"><div class="prose max-w-none whitespace-pre-line max-md:overflow-hidden" :class="more ? '' : 'max-md:max-h-48'">{{ $island->getTranslation('description', app()->getLocale()) }}</div>
                        <button type="button" class="btn-ghost mt-2 !py-1.5 md:hidden" x-show="! more" @click="more = true">{{ __('Show more') }}</button></div></section>

                @if ($photos->count() >= 2)<p class="mt-4"><a class="btn-ghost" href="{{ route('islands.slideshow', $island->slug) }}">{{ __('Watch the photo slideshow') }}</a></p>@endif

                @include('islands.partials.questions-about')

                @include('islands.partials.viewing')

                @if ($island->amenities)
                    <section class="mt-8"><h2 class="text-2xl font-semibold">{{ __('Amenities') }}</h2><div class="gold-rule my-3"></div>
                        <ul class="grid grid-cols-2 gap-2 sm:grid-cols-3">@foreach ($island->amenities as $a)<li class="flex items-center gap-2 text-sm"><span class="h-2 w-2 rounded-full bg-teal-ink"></span>{{ $labels[$a] ?? ucfirst($a) }}</li>@endforeach</ul></section>
                @endif

                @if ($island->video_url && ($tour['video']['type'] ?? null) !== 'file')
                    <section class="mt-8" id="video"><h2 class="text-2xl font-semibold">{{ __('Video') }}</h2><div class="gold-rule my-3"></div>
                        @if ($embed)<div x-data="{ on: false }" class="aspect-video overflow-hidden rounded-2xl bg-navy">
                            <button x-show="!on" type="button" @click="on = true" class="flex h-full w-full flex-col items-center justify-center gap-2 text-white"><span class="text-5xl" aria-hidden="true">▶</span><span class="font-semibold">{{ __('Play the video') }}</span><span class="text-xs text-white/70">{{ __('Loads from YouTube or Vimeo only when you press play') }}</span></button>
                            <template x-if="on"><iframe src="{{ $embed }}" class="h-full w-full" title="Video of {{ $title }}" loading="lazy" allow="fullscreen; picture-in-picture" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe></template></div>
                        @else<p class="text-sm"><a href="{{ $island->video_url }}" rel="noopener nofollow" target="_blank" class="underline decoration-gold">{{ __('Watch the video (opens another site)') }}</a></p>@endif</section>
                @endif

                @if ($island->getMedia('journal')->isNotEmpty())<section class="mt-8" id="updates"><h2 class="text-2xl font-semibold">Updates from the host</h2><div class="gold-rule my-3"></div>
                    <div class="grid gap-4 sm:grid-cols-2">@foreach ($island->getMedia('journal')->reverse()->take(6) as $m)<figure><img src="{{ $m->getAvailableUrl(['card']) }}" alt="{{ $m->getCustomProperty('note') }}" loading="lazy" width="800" height="600" class="aspect-[4/3] w-full rounded-lg object-cover"><figcaption class="mt-1 text-sm">{{ $m->created_at->format('j M Y') }} · {{ $m->getCustomProperty('note') }}</figcaption></figure>@endforeach</div></section>@endif
                @if ($island->building_rules)<section class="mt-8" id="building-rules"><h2 class="text-2xl font-semibold">{{ __('What you can build') }}</h2><div class="gold-rule my-3"></div><p class="whitespace-pre-line text-sm">{{ $island->building_rules }}</p><p class="mt-2 text-xs text-navy/70">{{ __('From the seller. Your lawyer and the local planning office confirm what is allowed before you buy.') }}</p></section>@endif

                @if ($island->guest_info)<section class="mt-8"><h2 class="text-2xl font-semibold">{{ __('Before you go') }}</h2><div class="gold-rule my-3"></div><p class="whitespace-pre-line text-sm">{{ $island->guest_info }}</p></section>@endif

                @if ($island->nearest_airport || $island->boat_access || $island->climate || $island->nearest_city || $island->nearest_hospital || $island->supply_port)
                    <details open x-data x-init="if (window.innerWidth < 768) $el.open = false" class="group mt-8"><summary class="min-h-11 cursor-pointer md:pointer-events-none md:list-none"><h2 class="inline text-2xl font-semibold">{{ __('Getting there and climate') }}</h2></summary><div class="gold-rule my-3"></div>
                        <dl class="grid gap-3 text-sm sm:grid-cols-2">
                            @if ($island->nearest_city)<div><dt class="font-semibold">{{ __('Nearest town') }}</dt><dd>{{ $island->nearest_city }}@if ($island->distance_to_city_km), {{ rtrim(rtrim(number_format((float) $island->distance_to_city_km, 1), '0'), '.') }} km away @endif</dd></div>@endif
                            @if ($island->airport_minutes)<div><dt class="font-semibold">{{ __('Minutes from airport') }}</dt><dd>{{ $island->airport_minutes }}</dd></div>@endif
                            @if ($island->nearest_airport)<div><dt class="font-semibold">{{ __('Nearest airport') }}</dt><dd>{{ $island->nearest_airport }}@if ($island->airport_distance_km), {{ rtrim(rtrim(number_format((float) $island->airport_distance_km, 1), '0'), '.') }} km away @endif</dd></div>@endif
                            @if ($island->boat_access)<div><dt class="font-semibold">{{ __('How you get there') }}</dt><dd>{{ $island->boat_access }}</dd></div>@endif
                            @if ($island->climate)<div><dt class="font-semibold">{{ __('Climate') }}</dt><dd>{{ $island->climate }}</dd></div>@endif
                            @if ($island->nearest_hospital)<div><dt class="font-semibold">{{ __('Nearest hospital') }}</dt><dd>{{ $island->nearest_hospital }}@if ($island->hospital_km), {{ rtrim(rtrim(number_format((float) $island->hospital_km, 1), '0'), '.') }} km @endif</dd></div>@endif
                            @if ($island->supply_port)<div><dt class="font-semibold">{{ __('Supplies from') }}</dt><dd>{{ $island->supply_port }}@if ($island->supply_port_km), {{ rtrim(rtrim(number_format((float) $island->supply_port_km, 1), '0'), '.') }} km @endif</dd></div>@endif
                            </dl></details>
                @endif

                @if ($island->lat && $island->lng)
                    <section class="mt-8"><h2 class="text-2xl font-semibold">{{ __('Location') }}</h2><div class="gold-rule my-3"></div>
                        @if ($island->pin_approximate)<p class="mt-3 rounded-xl bg-sand p-3 text-sm">{{ __('Approximate location: the pin marks the area named in the listing, not the island itself.') }}</p>@endif
                        @unless ($island->pin_approximate)<p class="mb-3 text-sm"><span class="font-semibold">{{ __('Flying time, roughly') }}:</span> {{ collect(\App\Support\FlightTimes::from((float) $island->lat, (float) $island->lng))->take(4)->map(fn ($h, $city) => __(':city about :hours h', ['city' => $city, 'hours' => $h]))->implode(' · ') }}<span class="block text-xs text-navy/70">{{ __('Straight-line estimate before connections and the last boat or flight.') }}</span></p>@endunless
                        <div x-data="islandMap(@js([['slug' => $island->slug, 'title' => $title, 'lat' => (float) $island->lat, 'lng' => (float) $island->lng]]), true, @js(['map' => __('Map'), 'satellite' => __('Satellite')]))">
                            <div class="h-80 overflow-hidden rounded-2xl ring-1 ring-navy/10"><div x-ref="map" class="h-full w-full"></div></div>
                            <div class="mt-2 flex flex-wrap items-center gap-3 text-xs text-navy/80">@unless ($island->pin_approximate)<button type="button" class="btn-ghost !py-1.5" @click="fly()">{{ __('Fly to the island (satellite)') }}</button>@endunless<button type="button" class="btn-ghost !py-1.5" @click="findNearby()" :disabled="nearby === 'loading'">{{ __('Show hospitals, airfields and ferries') }}</button><span role="status" x-show="nearby === 'none'" x-cloak>{{ __('Nothing mapped within 100 km') }}</span><span role="alert" class="text-danger" x-show="nearby === 'error'" x-cloak>{{ __('The map data service did not answer. Try again.') }}</span>
                                @if ($island->nearest_city && $island->distance_to_city_km)<span>{{ __('Nearest town') }}: {{ $island->nearest_city }}, {{ rtrim(rtrim(number_format((float) $island->distance_to_city_km, 1), '0'), '.') }} km</span>@endif
                                @if ($island->nearest_airport && $island->airport_distance_km)<span>{{ __('Nearest airport') }}: {{ $island->nearest_airport }}, {{ rtrim(rtrim(number_format((float) $island->airport_distance_km, 1), '0'), '.') }} km</span>@endif</div></div></section>
                @endif

                <section class="mt-8" id="questions"><h2 class="text-2xl font-semibold">{{ __('Questions and answers') }}</h2><div class="gold-rule my-3"></div>
                    @forelse ($island->questions->where('status', 'published')->whereNotNull('answer')->sortByDesc('answered_at')->take(10) as $q)
                        <div class="mb-4"><p class="font-semibold">{{ $q->question }}</p><p class="mt-1 whitespace-pre-line text-sm">{{ $q->answer }}</p><p class="mt-1 text-xs text-navy/70">Answered by the host · {{ $q->answered_at?->format('j M Y') }}</p></div>
                    @empty<p class="text-sm text-navy/70">{{ __('No questions yet. Be the first to ask.') }}</p>@endforelse
                    <details class="mt-2 text-sm"><summary class="cursor-pointer py-3 font-semibold underline decoration-gold">{{ __('Ask a question') }}</summary>
                        <form method="POST" action="{{ route('islands.questions.store', $island->slug) }}" class="mt-3 space-y-2" hx-boost="false">@csrf <x-honeypot />
                            <x-field name="asker_name" :label="__('Your first name (optional)')" maxlength="80" autocomplete="given-name" /><x-field name="question" :label="__('Your question about this island (no personal details, please)')" rows="3" required minlength="10" maxlength="500" />
                            <x-turnstile /><button class="btn-ghost !py-2">{{ __('Send question') }}</button><p class="text-xs text-navy/70">{{ __('It is shown here only if the host answers it. For a private conversation, send an enquiry instead.') }}</p></form></details></section>

                @if ($isRent && $blocked->isNotEmpty())
                    <section class="mt-8"><h2 class="text-2xl font-semibold">{{ __('Unavailable dates') }}</h2><div class="gold-rule my-3"></div>
                        <ul class="text-sm">@foreach ($island->availability as $a)<li>{{ $a->date_from->toFormattedDateString() }} to {{ $a->date_to->toFormattedDateString() }} ({{ $a->status }})</li>@endforeach</ul></section>
                @endif

                @if ($island->host)
                    <section class="mt-8 rounded-2xl bg-sand p-6">@if ($island->host->photoUrl())<img src="{{ $island->host->photoUrl() }}" alt="{{ $island->host->display_name }}" width="64" height="64" loading="lazy" class="mb-3 h-16 w-16 rounded-full object-cover">@endif<h2 class="text-xl font-semibold">{{ __('Hosted by') }} <a href="{{ route('hosts.show', $island->host) }}" class="underline decoration-gold">{{ $island->host->display_name }}</a></h2>
                        @if ($island->host->verified_at)<x-badge class="mt-2 !bg-teal-ink !text-white">{{ __('Verified host') }}</x-badge>@endif @if ($replyLabel = $island->host->responseTimeLabel())<x-badge class="mt-2">{{ $replyLabel }}</x-badge>@endif
                        @if ($island->host->availability_confirmed_at)<p class="mt-2 text-xs">{{ __('Availability last confirmed by the host on :date', ['date' => $island->host->availability_confirmed_at->translatedFormat('j M Y')]) }}</p>@endif
                        <p class="mt-2 text-sm">{{ \Illuminate\Support\Str::limit($island->host->bio, 220) }}</p></section>
                @endif

                <section class="mt-8" id="reviews"><h2 class="text-2xl font-semibold">{{ __('Reviews') }}</h2><div class="gold-rule my-3"></div>
                    @forelse ($island->reviews as $r)<div class="mb-3 border-b border-navy/10 pb-3 text-sm"><p class="font-semibold">{{ str_repeat('★', $r->rating) }} {{ $r->user->name }} <span class="text-xs font-normal text-navy/70">{{ __('· verified: completed an enquiry with the host') }}</span></p><p>{{ $r->body }}</p></div>
                    @empty <p class="text-sm text-navy/70">{{ __('No reviews yet.') }}</p> @endforelse
                    @auth
                        @php($canReview = app(\App\Actions\Reviews\SubmitReview::class)->eligibility($island, auth()->user())->allowed())
                        @if ($canReview)
                            <form method="POST" action="{{ route('reviews.store', $island->slug) }}" class="mt-4 space-y-2" hx-boost="false">@csrf
                                <label class="block text-sm font-medium">{{ __('Rating') }}<select name="rating" required class="field mt-1"><option value="">{{ __('Rating') }}</option>@foreach (range(5, 1) as $r)<option value="{{ $r }}">{{ $r }} ★</option>@endforeach</select></label>
                                <x-field name="body" :label="__('Share your experience')" rows="3" /><button class="btn-primary !py-2">{{ __('Submit review') }}</button></form>
                        @endif
                    @endauth</section>
            </div>

            <aside id="enquire" class="scroll-mt-24 lg:sticky lg:top-24 lg:max-h-[calc(100vh-7rem)] lg:self-start lg:overflow-y-auto">
                <div class="rounded-2xl bg-white p-6 shadow-xl ring-1 ring-navy/10" x-data="{ tab: '{{ $isSale ? 'buy' : 'rent' }}' }">
                    @if ($isSale && $isRent)
                        <div class="mb-4 flex gap-2"><button class="btn-ghost !py-2 flex-1" :class="tab==='buy' && '!bg-navy !text-white'" @click="tab='buy'">{{ __('Buy') }}</button><button class="btn-ghost !py-2 flex-1" :class="tab==='rent' && '!bg-navy !text-white'" @click="tab='rent'">{{ __('Rent') }}</button></div>
                    @endif

                    @if (session('status'))<p class="mb-3 alert alert-success">{{ session('status') }}</p>@endif
                    @if ($errors->any())<ul class="mb-3 alert alert-error">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>@endif

                    @if ($isSale)
                        <div x-show="tab==='buy'">
                            <p class="text-xs uppercase tracking-wide text-navy/70">{{ __('Price') }}</p>
                            <p class="font-display text-4xl font-bold leading-tight sm:text-5xl">{{ Currency::format((float) $island->sale_price, $island->sale_currency) }}</p>
                            @if ($island->pricePerHectare())<p class="text-sm text-navy/70">about {{ Currency::format($island->pricePerHectare(), $island->sale_currency) }} per hectare</p>@endif
                            @if ($cuts->isNotEmpty())<p class="mt-1 text-sm font-semibold text-success">Price reduced from {{ Currency::format((float) $cuts->first()->old_price, $island->sale_currency) }} on {{ $cuts->first()->created_at->format('j M Y') }}</p>@endif
                            @if ($island->offers_by && $island->offers_by->isFuture())<p class="mt-1 text-sm font-semibold">{{ __('Best offers by :date', ['date' => $island->offers_by->format('j M Y')]) }}
                                <span x-data="{ end: {{ $island->offers_by->copy()->endOfDay()->getTimestamp() * 1000 }}, left: '', tick() { const s = Math.max(0, Math.floor((this.end - Date.now()) / 1000)); this.left = Math.floor(s / 86400) + @js(__('d')) + ' ' + Math.floor(s % 86400 / 3600) + @js(__('h')) + ' ' + Math.floor(s % 3600 / 60) + @js(__('m')) } }"
                                      x-init="tick(); setInterval(() => tick(), 60000)" class="font-normal text-navy/70" x-text="'(' + left + ' ' + @js(__('left')) + ')'"></span></p>@endif
                            @if ($panelSettings->buyer_guide_pdf || app(\App\Settings\IntegrationSettings::class)->whatsapp_broadcast)<p class="mt-3 flex flex-wrap gap-x-4 text-sm" data-more-ways>@if ($panelSettings->buyer_guide_pdf)<a class="inline-flex min-h-11 items-center underline" href="{{ route('buyer-guide') }}">{{ __('Get the free buying guide') }}</a>@endif @if (app(\App\Settings\IntegrationSettings::class)->whatsapp_broadcast)<a class="inline-flex min-h-11 items-center underline" href="{{ route('whatsapp-alerts') }}">{{ __('New islands on WhatsApp') }}</a>@endif</p>@endif
                            @php($feeGuide = $island->sale_price ? \App\Models\CountryGuide::approvedFor($island->country_code) : null)
                            @if ($feeGuide && ($feeGuide->legal_fee_percent || $feeGuide->transfer_tax_percent))
                                <p class="mt-2 text-sm" data-fees>{{ __('With typical legal fees and transfer tax here, about :total.', ['total' => Currency::format((float) $island->sale_price * (1 + ((float) $feeGuide->legal_fee_percent + (float) $feeGuide->transfer_tax_percent) / 100), $island->sale_currency)]) }} <span class="text-navy/70">{{ __('An estimate; your lawyer confirms the figures.') }}</span></p>
                            @endif
                            <p class="mt-2 text-xs text-navy/70" data-updated>{{ __('Listing last updated on :date', ['date' => $island->updated_at->translatedFormat('j M Y')]) }}</p>
                            @if (config('agent.viewing_on_island_page', true))<p class="mt-2 text-sm"><a class="inline-flex min-h-11 items-center underline" href="#viewing" data-book-call>{{ __('Choose a time for a video call') }}</a></p>@endif
                            @unless ($island->sale_price)<a href="#enquire" class="btn-primary mt-3 w-full" data-ask-price>{{ __('Ask for the price') }}</a>@endunless
                            <p class="mt-1 text-xs"><a class="underline" href="{{ route('cost-calculator', ['price' => (int) $island->sale_price]) }}">{{ __('Estimate the total cost of owning it') }}</a> · <a class="underline" href="{{ route('due-diligence', ['island' => $island->slug]) }}">{{ __('Checklist for this island') }}</a> · <a class="underline" href="{{ route('trip-planner', ['island' => $island->slug]) }}">{{ __('Plan a viewing trip') }}</a></p>
                            @if ($valuation)
                                @php($scopeText = str_starts_with($valuation['scope'], 'similar') ? __('similar :type islands in this country', ['type' => mb_strtolower(__(ucfirst((string) $island->island_type)))]) : __('islands in this country'))
                                <p class="mt-3 border-t border-navy/10 pt-3 text-xs" data-valuation>{{ __('Similar listings suggest about') }} <strong>{{ __(':low to :high', ['low' => Currency::format($valuation['low'], $valuation['currency']), 'high' => Currency::format($valuation['high'], $valuation['currency'])]) }}</strong> {{ __('for an island this size (:count :scope).', ['count' => $valuation['count'], 'scope' => $scopeText]) }}
                                @if ($valuation['position'])
                                    @php($positionHtml = __('This asking price is :position that range.', ['position' => '<strong>'.e(__($valuation['position'])).'</strong>']))
                                    {!! $positionHtml !!}
                                @endif
                                <span class="text-navy/70">{{ __('Based only on asking prices on this site: not an appraisal. Get an independent valuation before you buy.') }}</span></p>@endif
                            @if ($island->priceChanges->isNotEmpty())<details class="text-xs text-navy/70"><summary class="cursor-pointer py-3.5">{{ __('Price history') }}</summary>
                                <svg viewBox="0 0 200 50" class="mt-2 h-14 w-full text-teal-ink" role="img" aria-label="{{ __('Price history') }}" preserveAspectRatio="none"><polyline fill="none" stroke="currentColor" stroke-width="2" vector-effect="non-scaling-stroke" points="{{ $island->priceSparkline() }}" /></svg>
                                <ul class="mt-1">@foreach ($island->priceChanges->take(5) as $c)<li>{{ $c->created_at->format('j M Y') }}: {{ Currency::format((float) $c->old_price, $island->sale_currency) }} to {{ Currency::format((float) $c->new_price, $island->sale_currency) }}</li>@endforeach</ul></details>@endif
                            <details class="mt-4 text-sm" data-offer @if (old('type') === 'offer') open @endif><summary class="cursor-pointer py-3 font-semibold underline decoration-gold">{{ __('Make an offer') }}</summary>
                                <form method="POST" action="{{ route('enquiries.store', $island->slug) }}" class="mt-3 space-y-2" hx-boost="false">@csrf <x-honeypot /><input type="hidden" name="type" value="offer">
                                    <div class="flex items-end gap-2"><x-field name="offer_amount" :label="__('Your offer')" type="number" min="1" step="any" required wrap="flex-1" /><select name="offer_currency" class="field w-28" aria-label="{{ __('Currency') }}">@foreach (\App\Support\Currency::SUPPORTED as $code)<option @selected($code === ($island->sale_currency ?? 'USD'))>{{ $code }}</option>@endforeach</select></div>
                                    <x-field name="name" :label="__('Your name')" required autocomplete="name" :when="old('type') === 'offer'" /><x-field name="email" :label="__('Email')" type="email" required autocomplete="email" :when="old('type') === 'offer'" />
                                    <x-field name="message" :label="__('Anything the host should know (conditions, timing)')" rows="2" required minlength="10" :when="old('type') === 'offer'" :value="__('I would like to make an offer on :title.', ['title' => $title])" />
                                    <x-turnstile /><button class="btn-ghost w-full">{{ __('Send my offer') }}</button>
                                    <p class="text-xs text-navy/70">{{ __('An offer is a message to the host. It is not binding and no money is taken here. Never pay anything before an independent lawyer has checked the title.') }}</p></form></details>
                            <form method="POST" action="{{ route('enquiries.store', $island->slug) }}" class="mt-4 space-y-3" hx-boost="false" enctype="multipart/form-data">@csrf <x-honeypot />
                                <input type="hidden" name="type" value="buy">
                                @auth @if ($panelSettings->abandoned_reminder)<div x-data x-init="$el.closest('form').addEventListener('input', () => fetch(@js(route('islands.started', $island->slug)), { method: 'POST', headers: { 'X-CSRF-TOKEN': @js(csrf_token()) } }), { once: true })"></div>@endif @endauth
                                <x-field name="name" :label="__('Your name')" required autocomplete="name" :when="old('type') === 'buy'" :value="auth()->user()?->name" />
                                <x-field name="email" :label="__('Email')" type="email" required autocomplete="email" :when="old('type') === 'buy'" :value="auth()->user()?->email" />
                                <x-field name="message" :label="__('Message')" rows="3" required minlength="10" :when="old('type') === 'buy'" :value="$island->sale_price ? __('I am interested in :title. Please send me more details.', ['title' => $title]) : __('What is the asking price of :title? Please send me more details.', ['title' => $title])" />
                                @include('islands.partials.dictate')
                                @include('islands.partials.qualify', ['phoneField' => true])
                                @if ($panelSettings->voice_notes)@include('islands.partials.voice-note')@endif
                                <label class="flex min-h-11 items-center gap-2 text-xs"><input type="checkbox" name="follow_up_consent" value="1" class="h-5 w-5">{{ $panelSettings->follow_up_series ? __('Email me follow-ups about this enquiry (at most three)') : __('Email me one follow-up about this enquiry') }}</label>
                                @if ($panelSettings->enquiry_similar && $similar->isNotEmpty())
                                    <fieldset class="text-xs"><legend class="font-semibold">{{ __('Also ask about these similar islands') }}</legend>
                                        @foreach ($similar->take(3) as $other)<label class="flex min-h-11 items-center gap-2"><input type="checkbox" name="also[]" value="{{ $other->slug }}" class="h-5 w-5">{{ $other->title }}</label>@endforeach</fieldset>
                                @endif
                                <x-turnstile /><button class="btn-primary w-full">{{ __('Send enquiry') }}</button>
                                <p class="text-center text-xs"><a class="inline-flex min-h-11 items-center underline" href="{{ route('due-diligence', ['island' => $island->slug]) }}">{{ __('What to check before you make an offer') }}</a></p>
                                <div class="border-t border-navy/10 pt-3 text-xs"><p class="font-semibold">{{ __('What happens next') }}</p>
                                    <ol class="mt-1 list-decimal space-y-0.5 ps-4 text-navy/80"><li>{{ __('Your message goes to the host by email.') }}</li><li>{{ __('The host replies to you directly, usually within a few days.') }}</li><li>{{ __('No payments are taken on this site.') }}</li></ol></div>
                            </form>
                        </div>
                    @endif

                    @if ($isRent)
                        <div x-show="tab==='rent'" x-data="rentCard(@js(['nightly' => $nightly, 'currency' => Currency::current(), 'blocked' => $blocked->map(fn ($b) => ['from' => $b['from'], 'to' => $b['to']])->all(), 'minNights' => $island->min_nights]))">
                            <p class="text-xs uppercase tracking-wide text-navy/70">{{ __('From') }}</p>
                            <p class="font-display text-3xl font-bold">{{ Currency::format((float) $island->rent_price_night, $island->rent_currency) }}<span class="text-base font-normal"> {{ __('per night') }}</span></p>
                            @if ($island->rent_price_month)<p class="text-sm text-navy/70">{{ __('Long stay: :price per month', ['price' => Currency::format((float) $island->rent_price_month, $island->rent_currency)]) }}</p>@endif
                            @if ($island->seasonalPrices->isNotEmpty())<details class="text-xs text-navy/70"><summary class="cursor-pointer py-3.5">{{ __('Seasonal prices') }}</summary><ul class="mt-1">@foreach ($island->seasonalPrices as $sp)<li>{{ $sp->label }}: {{ $sp->date_from->format('j M Y') }} to {{ $sp->date_to->format('j M Y') }}, {{ Currency::format((float) $sp->price_night, $island->rent_currency) }} / night</li>@endforeach</ul></details>@endif
                            <form method="POST" action="{{ route('enquiries.store', $island->slug) }}" class="mt-4 space-y-3" hx-boost="false">@csrf <x-honeypot />
                                <input type="hidden" name="type" value="rent"><input type="hidden" name="check_in" :value="checkIn"><input type="hidden" name="check_out" :value="checkOut">
                                <label class="block text-sm font-medium">{{ __('Dates') }}<input x-ref="range" placeholder="{{ __('Select dates') }}" readonly class="field mt-1"></label>
                                <label class="block text-sm font-medium">{{ __('Guests') }}<input name="guests" type="number" x-model="guests" min="1" max="{{ $island->max_guests ?? 100 }}" class="field mt-1"></label>
                                <p x-show="estimate" x-cloak class="rounded-xl bg-sand p-3 text-sm">{{ __('Estimate:') }} <strong x-text="estimate"></strong> <span x-text="`{{ __('for :n nights', ['n' => '__N__']) }}`.replace('__N__', nights)"></span></p>
                                <p x-show="tooShort" x-cloak class="text-sm text-danger">{{ __('Minimum stay is :n nights.', ['n' => $island->min_nights]) }}</p>
                                <x-field name="name" :label="__('Your name')" required autocomplete="name" :when="old('type') === 'rent'" :value="auth()->user()?->name" />
                                <x-field name="email" :label="__('Email')" type="email" required autocomplete="email" :when="old('type') === 'rent'" :value="auth()->user()?->email" />
                                <x-field name="message" :label="__('Message')" rows="3" required minlength="10" :when="old('type') === 'rent'" :placeholder="__('Tell the host about your trip…')" />
                                <details class="text-sm"><summary class="cursor-pointer py-3 font-semibold">{{ __('Ask the host to help arrange') }}</summary>@foreach (\App\Models\Enquiry::NEEDS as $key => $label)<label class="flex min-h-11 items-center gap-2"><input type="checkbox" name="needs[]" value="{{ $key }}"> {{ ucfirst($label) }}</label>@endforeach</details>
                                <x-turnstile /><button class="btn-primary w-full" :disabled="!nights || tooShort">{{ __('Request to book') }}</button>
                                <div class="border-t border-navy/10 pt-3 text-xs"><p class="font-semibold">{{ __('What happens next') }}</p>
                                    <ol class="mt-1 list-decimal space-y-0.5 ps-4 text-navy/80"><li>{{ __('Your message goes to the host by email.') }}</li><li>{{ __('The host replies to you directly, usually within a few days.') }}</li><li>{{ __('No payment is taken on this site. The host will confirm availability.') }}</li></ol></div>
                            </form>
                        </div>
                    @endif
                </div>
                <details class="mt-3 text-sm"><summary class="cursor-pointer py-3 text-navy/70">{{ __('Report this listing') }}</summary>
                    <form method="POST" action="{{ route('enquiries.store', $island->slug) }}" class="mt-2 space-y-2" hx-boost="false">@csrf <x-honeypot />
                        <input type="hidden" name="type" value="report"><x-field name="name" :label="__('Your name')" required autocomplete="name" :when="old('type') === 'report'" /><x-field name="email" :label="__('Email')" type="email" required autocomplete="email" :when="old('type') === 'report'" />
                        <label class="flex min-h-11 items-center gap-2"><input type="checkbox" name="claim" value="1" class="h-5 w-5">{{ __('This is my listing and I want to manage it') }}</label>
                        <x-field name="message" :label="__('What is wrong with this listing?')" rows="2" required minlength="10" :when="old('type') === 'report'" /><button class="btn-ghost !py-2 w-full">{{ __('Send report') }}</button></form></details>
            </aside>
        </div>

        <div class="fixed inset-x-0 bottom-0 z-30 border-t border-navy/10 bg-white/95 p-3 shadow-2xl backdrop-blur lg:hidden">
            <div class="flex items-center gap-3">@if ($isSale && $island->sale_price)<p class="font-display text-lg font-semibold leading-tight">{{ Currency::format((float) $island->sale_price, $island->sale_currency) }}</p>@endif@if ($site->whatsapp)<a href="https://wa.me/{{ preg_replace('/\D/', '', $site->whatsapp) }}?text={{ urlencode('Hello, I am interested in '.$title.' '.route('islands.show', $island->slug)) }}" class="btn-ghost ms-auto shrink-0" rel="noopener" target="_blank" data-sticky-whatsapp>WhatsApp</a>@endif<a href="#enquire" class="btn-primary flex-1 sm:flex-none {{ $site->whatsapp ? '' : 'ms-auto' }}">{{ $isRent && ! $isSale ? __('Request to book') : ($isSale && ! $island->sale_price ? __('Ask for the price') : __('Send enquiry')) }}</a></div></div>

        @if ($similar->isNotEmpty())
            <section class="mt-16"><h2 class="text-2xl font-semibold">{{ __('Similar islands') }}</h2><div class="gold-rule my-3"></div>
                <x-verify-note class="mb-4" />
                <div class="flex snap-x gap-4 overflow-x-auto pb-2 max-sm:[&>*]:w-4/5 max-sm:[&>*]:shrink-0 max-sm:[&>*]:snap-start sm:grid sm:grid-cols-2 sm:gap-6 sm:pb-0 lg:grid-cols-3">@foreach ($similar as $s)<x-island-card :island="$s" />@endforeach</div></section>
        @endif
    </div>
    @if ($panelSettings->exit_popup)@include('growth.exit-popup')@endif
</x-app-layout>
