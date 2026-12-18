@php
    use App\Support\Currency;
    $title = $island->getTranslation('title', 'en');
    $photos = $island->getMedia('photos');
    $isRent = in_array($island->listing_type, ['rent', 'both']);
    $isSale = in_array($island->listing_type, ['sale', 'both']);
    $embed = \App\Support\VideoEmbed::embedUrl($island->video_url);
    $cuts = $island->priceChanges->where('created_at', '>=', now()->subDays(\App\Models\Island::PRICE_DROP_DAYS))->filter(fn ($c) => (float) $c->new_price < (float) $c->old_price);
    $site = app(\App\Settings\SiteSettings::class);
    $blocked = $island->availability->map(fn ($a) => ['from' => $a->date_from->toDateString(), 'to' => $a->date_to->toDateString()])->values();
    $nightly = $island->rent_price_night ? round(Currency::convert((float) $island->rent_price_night, $island->rent_currency)) : 0;
    $labels = \App\Support\IslandVocab::AMENITIES;
    $ownership = [
        'freehold' => ['Freehold', 'You can own the land outright. Check the title with an independent local lawyer.'],
        'torrens_title' => ['Torrens title', 'A government-guaranteed title. Foreign ownership may still be restricted: verify before paying anything.'],
        'tax_declaration' => ['Tax declaration only', 'A tax declaration is not proof of ownership. Treat with caution and seek legal advice.'],
        'leasehold' => ['Leasehold', 'You lease rather than own. Check the lease length and renewal terms.'],
        'corporation' => ['Corporation', 'Held through a company. Foreigners often buy via a locally registered corporation; get legal advice.'],
        'other' => ['Other', 'Ownership structure varies. Ask the host for documents and verify them independently.'],
    ][$island->ownership_type] ?? null;
    $schema = array_filter([
        '@context' => 'https://schema.org', '@type' => 'RealEstateListing', 'name' => $title, 'url' => route('islands.show', $island->slug),
        'description' => strip_tags((string) $island->getTranslation('description', 'en')),
        'image' => $photos->map(fn ($m) => url($m->getUrl('hero')))->all() ?: null,
        'datePosted' => $island->published_at?->toDateString(),
        'about' => array_filter(['@type' => 'Place', 'name' => $title,
            'geo' => $island->lat ? ['@type' => 'GeoCoordinates', 'latitude' => (float) $island->lat, 'longitude' => (float) $island->lng] : null,
            'address' => array_filter(['@type' => 'PostalAddress', 'addressRegion' => $island->region, 'addressCountry' => $island->country_code]),
            'containedInPlace' => $island->country ? ['@type' => 'Country', 'name' => $island->country->name] : null]),
        'offers' => array_filter(['@type' => 'Offer', 'price' => $island->sale_price ?? $island->rent_price_night, 'priceCurrency' => $island->sale_price ? $island->sale_currency : $island->rent_currency, 'availability' => 'https://schema.org/InStock', 'url' => route('islands.show', $island->slug)]),
        'aggregateRating' => $island->reviews->isNotEmpty() ? ['@type' => 'AggregateRating', 'ratingValue' => round($island->reviews->avg('rating'), 1), 'reviewCount' => $island->reviews->count(), 'bestRating' => 5, 'worstRating' => 1] : null,
        'breadcrumb' => ['@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => $island->country?->name ?? 'Islands', 'item' => route('islands.index', ['country' => $island->country_code])],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $title],
        ]],
    ]);
@endphp
<x-app-layout :title="$island->meta_title ?: $title" :description="$island->meta_description ?: \Illuminate\Support\Str::limit(strip_tags((string) $island->getTranslation('description', 'en')), 155)" :schema="$schema" :image="$photos->first()?->getUrl('hero')" :preload="$photos->first()?->getUrl('card')" :preload-srcset="$photos->first() ? $photos->first()->getUrl('thumb').' 400w, '.$photos->first()->getUrl('card').' 800w, '.$photos->first()->getUrl('hero').' 1600w' : null">
    <div x-data x-init="$store.recent.add({ slug: '{{ $island->slug }}', title: @js($island->getTranslation('title', 'en')) })" hidden></div>
    <div class="mx-auto max-w-7xl px-4 py-8 pb-24 sm:px-6 lg:pb-8" x-data="gallery" x-init="navigator.sendBeacon('{{ route('islands.view', $island->slug) }}', new URLSearchParams({ _token: document.querySelector('meta[name=csrf-token]').content }))">
        <nav aria-label="{{ __('Breadcrumb') }}" class="text-xs text-navy/70">
            <a href="{{ route('home') }}">{{ __('Home') }}</a> / <a href="{{ route('islands.index', ['country' => $island->country_code]) }}">{{ $island->country?->name }}</a> / {{ $title }}</nav>

        <div class="mt-4 grid gap-2 overflow-hidden rounded-2xl sm:grid-cols-4 sm:grid-rows-2 sm:h-[28rem]">
            @forelse ($photos->take(5) as $i => $photo)
                <a href="{{ $photo->getUrl('hero') }}" class="glightbox {{ $i === 0 ? 'sm:col-span-2 sm:row-span-2' : '' }} overflow-hidden"><img src="{{ $photo->getUrl('card') }}" srcset="{{ $photo->getUrl('thumb') }} 400w, {{ $photo->getUrl('card') }} 800w, {{ $photo->getUrl('hero') }} 1600w" sizes="{{ $i === 0 ? '(min-width: 640px) 50vw, 100vw' : '25vw' }}" alt="{{ $photo->getCustomProperty('alt') ?: $title }}" class="h-full w-full object-cover transition duration-700 hover:scale-105" decoding="async" {!! $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' !!}></a>
            @empty
                <x-island-media :island="$island" conversion="hero" :priority="true" class="min-h-64 sm:col-span-4 sm:row-span-2 h-full w-full" />
            @endforelse
        </div>

        @if ($tour['any'])
            <section class="mt-4 rounded-2xl bg-sand p-4" aria-label="{{ __('Real views of this island') }}">
                <div class="flex flex-wrap items-center gap-2">
                    @foreach ($tour['modes'] as $mode)<x-badge class="{{ $mode === 'illustrated' ? '!bg-navy/70 !text-white' : '!bg-teal-ink !text-white' }}">{{ __(\App\Support\Tour::labels()[$mode][0]) }}</x-badge>@endforeach
                    @if ($tour['panoramas'])<button type="button" class="btn-primary !py-2" data-tour-open>{{ __('Explore in 360') }}</button>@endif
                    @if ($tour['video'])<a href="#video" class="btn-ghost !py-2">{{ __('Watch the video') }}</a>@endif
                    @if ($tour['model'])<button type="button" class="btn-primary !py-2" data-model-open>{{ __('View the 3D scan') }}</button>@endif
                </div>
                <ul class="mt-3 space-y-1 text-xs text-navy/80">@foreach ($tour['modes'] as $mode)<li><strong>{{ __(\App\Support\Tour::labels()[$mode][0]) }}:</strong> {{ __(\App\Support\Tour::labels()[$mode][1]) }}</li>@endforeach</ul>
                @if ($tour['model'])<div id="model-stage" hidden data-src="{{ $tour['model']['url'] }}" data-poster="{{ $photos->first()?->getUrl('hero') }}" data-alt="{{ $title }}" data-ar="{{ __('See it in your space (AR)') }}" class="relative mt-3"></div>@endif
                <p id="tour-fallback" hidden class="mt-2 text-xs text-navy/80">{{ __('Your device cannot show 360 views. The photos above show the island.') }}</p>
            </section>
            @if ($tour['panoramas'])
                <script type="application/json" id="tour-data">@json(['panoramas' => $tour['panoramas']])</script>
                <div id="tour-overlay" hidden class="fixed inset-0 z-[100] bg-navy" role="dialog" aria-modal="true" aria-label="{{ __('360 photo tour') }}">
                    <div id="tour-viewer" class="h-[100dvh] w-full"></div>
                    <button id="tour-close" type="button" class="absolute right-3 top-3 z-[101] flex h-11 w-11 items-center justify-center rounded-full bg-navy/80 text-2xl text-white" aria-label="{{ __('Close') }}">×</button>
                </div>
            @endif
        @endif

        <div class="mt-8 grid gap-10 lg:grid-cols-[1fr_24rem]">
            <div>
                <p class="text-sm font-semibold uppercase tracking-wide text-teal-ink">{{ $island->country?->flag }} {{ $island->region }}{{ $island->region ? ', ' : '' }}{{ $island->country?->name }}</p>
                <h1 class="mt-1 text-4xl font-bold md:text-5xl">{{ $title }}</h1>
                <p class="mt-2 text-lg text-navy/70">{{ $island->getTranslation('tagline', 'en') }}</p>
                <div class="mt-4 flex flex-wrap items-center gap-3">
                    @if ($island->site_visited_on)<x-badge class="!bg-teal-ink !text-white" title="{{ __('Our team visited or independently confirmed the island on this date') }}">Site visited {{ $island->site_visited_on->format('M Y') }}</x-badge>@endif
                    @if ($island->is_verified)<a href="{{ route('how-we-verify') }}" title="{{ __('What does Verified mean?') }}"><x-badge class="!bg-teal-ink !text-white">{{ __('Verified listing') }}</x-badge></a>@endif
                    @auth @include('islands.partials.favourite', ['island' => $island, 'favourited' => auth()->user()->favourites()->whereKey($island->id)->exists()])
                    @else <a href="{{ route('login') }}" class="btn-ghost !py-2">{{ __('Save') }}</a> @endauth
                    <button x-data type="button" class="btn-ghost !py-2" @click="navigator.share ? navigator.share({ title: @js($title), url: location.href }) : navigator.clipboard.writeText(location.href)">{{ __('Share') }}</button>
                    @if ($site->whatsapp)<a href="https://wa.me/{{ preg_replace('/\D/', '', $site->whatsapp) }}?text={{ urlencode('Hello, I am interested in '.$title) }}" class="btn-ghost !py-2" rel="noopener" target="_blank">{{ __('WhatsApp') }}</a>@endif
                </div>

                <dl class="mt-8 grid grid-cols-2 gap-4 rounded-2xl bg-sand p-6 sm:grid-cols-4">
                    @foreach ([['Area', $island->area_ha ? rtrim(rtrim(number_format((float) $island->area_ha, 1), '0'), '.').' ha' : null], ['Type', $island->island_type ? ucfirst($island->island_type) : null], ['Bedrooms', $island->bedrooms], ['Max guests', $island->max_guests], ['Nearest city', $island->nearest_city], ['Distance', $island->distance_to_city_km ? $island->distance_to_city_km.' km' : null]] as [$k, $v])
                        @if ($v)<div><dt class="text-xs uppercase tracking-wide text-navy/70">{{ $k }}</dt><dd class="font-semibold">{{ $v }}</dd></div>@endif
                    @endforeach
                </dl>

                @if ($ownership)
                    <div class="mt-8 rounded-2xl border border-gold/50 bg-gold/10 p-6">
                        <p class="font-semibold"><span class="badge !bg-gold">{{ __('Ownership') }}</span> {{ $ownership[0] }}{{ $island->lease_years ? ' ('.$island->lease_years.' years)' : '' }}</p>
                        <p class="mt-2 text-sm">{{ $ownership[1] }}</p>
                        <p class="mt-2 text-sm font-semibold">{{ __('Never pay a deposit before verifying title. This site does not take payments or deposits.') }}</p>
                    </div>
                @endif

                <section class="mt-8"><h2 class="text-2xl font-semibold">{{ __('About this island') }}</h2><div class="gold-rule my-3"></div>
                    <div class="prose max-w-none whitespace-pre-line">{{ $island->getTranslation('description', 'en') }}</div></section>

                @if ($island->amenities)
                    <section class="mt-8"><h2 class="text-2xl font-semibold">{{ __('Amenities') }}</h2><div class="gold-rule my-3"></div>
                        <ul class="grid grid-cols-2 gap-2 sm:grid-cols-3">@foreach ($island->amenities as $a)<li class="flex items-center gap-2 text-sm"><span class="h-2 w-2 rounded-full bg-teal-ink"></span>{{ $labels[$a] ?? ucfirst($a) }}</li>@endforeach</ul></section>
                @endif

                @if ($island->video_url)
                    <section class="mt-8" id="video"><h2 class="text-2xl font-semibold">{{ __('Video') }}</h2><div class="gold-rule my-3"></div>
                        @if ($embed)<div x-data="{ on: false }" class="aspect-video overflow-hidden rounded-2xl bg-navy">
                            <button x-show="!on" type="button" @click="on = true" class="flex h-full w-full flex-col items-center justify-center gap-2 text-white"><span class="text-5xl" aria-hidden="true">▶</span><span class="font-semibold">{{ __('Play the video') }}</span><span class="text-xs text-white/70">{{ __('Loads from YouTube or Vimeo only when you press play') }}</span></button>
                            <template x-if="on"><iframe src="{{ $embed }}" class="h-full w-full" title="Video of {{ $title }}" loading="lazy" allow="fullscreen; picture-in-picture" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe></template></div>
                        @elseif ($tour['video'] && $tour['video']['type'] === 'file')<div x-data="lazyVideo" class="overflow-hidden rounded-2xl bg-navy"><video x-ref="video" src="{{ $island->video_url }}" poster="{{ $photos->first()?->getUrl('hero') }}" preload="none" muted loop playsinline class="aspect-video w-full object-cover" aria-label="{{ __('Video of') }} {{ $title }}"></video></div>
                        @else<p class="text-sm"><a href="{{ $island->video_url }}" rel="noopener nofollow" target="_blank" class="underline decoration-gold">{{ __('Watch the video (opens another site)') }}</a></p>@endif</section>
                @endif

                @if ($island->guest_info)<section class="mt-8"><h2 class="text-2xl font-semibold">{{ __('Before you go') }}</h2><div class="gold-rule my-3"></div><p class="whitespace-pre-line text-sm">{{ $island->guest_info }}</p></section>@endif

                @if ($island->nearest_airport || $island->boat_access || $island->climate || $island->nearest_city)
                    <section class="mt-8"><h2 class="text-2xl font-semibold">{{ __('Getting there and climate') }}</h2><div class="gold-rule my-3"></div>
                        <dl class="grid gap-3 text-sm sm:grid-cols-2">
                            @if ($island->nearest_city)<div><dt class="font-semibold">{{ __('Nearest town') }}</dt><dd>{{ $island->nearest_city }}@if ($island->distance_to_city_km), {{ rtrim(rtrim(number_format((float) $island->distance_to_city_km, 1), '0'), '.') }} km away @endif</dd></div>@endif
                            @if ($island->nearest_airport)<div><dt class="font-semibold">{{ __('Nearest airport') }}</dt><dd>{{ $island->nearest_airport }}@if ($island->airport_distance_km), {{ rtrim(rtrim(number_format((float) $island->airport_distance_km, 1), '0'), '.') }} km away @endif</dd></div>@endif
                            @if ($island->boat_access)<div><dt class="font-semibold">{{ __('How you get there') }}</dt><dd>{{ $island->boat_access }}</dd></div>@endif
                            @if ($island->climate)<div><dt class="font-semibold">{{ __('Climate') }}</dt><dd>{{ $island->climate }}</dd></div>@endif</dl></section>
                @endif

                @if ($island->lat && $island->lng)
                    <section class="mt-8"><h2 class="text-2xl font-semibold">{{ __('Location') }}</h2><div class="gold-rule my-3"></div>
                        <div x-data="islandMap(@js([['slug' => $island->slug, 'title' => $title, 'lat' => (float) $island->lat, 'lng' => (float) $island->lng]]), true, @js(['map' => __('Map'), 'satellite' => __('Satellite')]))">
                            <div class="h-80 overflow-hidden rounded-2xl ring-1 ring-navy/10"><div x-ref="map" class="h-full w-full"></div></div>
                            <div class="mt-2 flex flex-wrap items-center gap-3 text-xs text-navy/80"><button type="button" class="btn-ghost !py-1.5" @click="fly()">{{ __('Fly to the island (satellite)') }}</button>
                                @if ($island->nearest_city && $island->distance_to_city_km)<span>{{ __('Nearest town') }}: {{ $island->nearest_city }}, {{ rtrim(rtrim(number_format((float) $island->distance_to_city_km, 1), '0'), '.') }} km</span>@endif
                                @if ($island->nearest_airport && $island->airport_distance_km)<span>{{ __('Nearest airport') }}: {{ $island->nearest_airport }}, {{ rtrim(rtrim(number_format((float) $island->airport_distance_km, 1), '0'), '.') }} km</span>@endif</div></div></section>
                @endif

                <section class="mt-8" id="questions"><h2 class="text-2xl font-semibold">{{ __('Questions and answers') }}</h2><div class="gold-rule my-3"></div>
                    @forelse ($island->questions->where('status', 'published')->whereNotNull('answer')->sortByDesc('answered_at')->take(10) as $q)
                        <div class="mb-4"><p class="font-semibold">{{ $q->question }}</p><p class="mt-1 whitespace-pre-line text-sm">{{ $q->answer }}</p><p class="mt-1 text-xs text-navy/70">Answered by the host · {{ $q->answered_at?->format('j M Y') }}</p></div>
                    @empty<p class="text-sm text-navy/70">{{ __('No questions yet. Be the first to ask.') }}</p>@endforelse
                    <details class="mt-2 text-sm"><summary class="cursor-pointer font-semibold underline decoration-gold">{{ __('Ask a question') }}</summary>
                        <form method="POST" action="{{ route('islands.questions.store', $island->slug) }}" class="mt-3 space-y-2" hx-boost="false">@csrf <x-honeypot />
                            <input name="asker_name" maxlength="80" placeholder="Your first name (optional)" class="field"><textarea name="question" rows="3" required minlength="10" maxlength="500" placeholder="Your question about this island (no personal details, please)" class="field"></textarea>
                            <x-turnstile /><button class="btn-ghost !py-2">{{ __('Send question') }}</button><p class="text-xs text-navy/70">{{ __('It is shown here only if the host answers it. For a private conversation, send an enquiry instead.') }}</p></form></details></section>

                @if ($isRent && $blocked->isNotEmpty())
                    <section class="mt-8"><h2 class="text-2xl font-semibold">{{ __('Unavailable dates') }}</h2><div class="gold-rule my-3"></div>
                        <ul class="text-sm">@foreach ($island->availability as $a)<li>{{ $a->date_from->toFormattedDateString() }} to {{ $a->date_to->toFormattedDateString() }} ({{ $a->status }})</li>@endforeach</ul></section>
                @endif

                @if ($island->host)
                    <section class="mt-8 rounded-2xl bg-sand p-6"><h2 class="text-xl font-semibold">{{ __('Hosted by') }} <a href="{{ route('hosts.show', $island->host) }}" class="underline decoration-gold">{{ $island->host->display_name }}</a></h2>
                        @if ($island->host->verified_at)<x-badge class="mt-2 !bg-teal-ink !text-white">{{ __('Verified host') }}</x-badge>@endif @if ($replyLabel = $island->host->responseTimeLabel())<x-badge class="mt-2">{{ $replyLabel }}</x-badge>@endif
                        <p class="mt-2 text-sm">{{ \Illuminate\Support\Str::limit($island->host->bio, 220) }}</p></section>
                @endif

                <section class="mt-8" id="reviews"><h2 class="text-2xl font-semibold">{{ __('Reviews') }}</h2><div class="gold-rule my-3"></div>
                    @forelse ($island->reviews as $r)<div class="mb-3 border-b border-navy/10 pb-3 text-sm"><p class="font-semibold">{{ str_repeat('★', $r->rating) }} {{ $r->user->name }} <span class="text-xs font-normal text-navy/70">{{ __('· verified: completed an enquiry with the host') }}</span></p><p>{{ $r->body }}</p></div>
                    @empty <p class="text-sm text-navy/70">{{ __('No reviews yet.') }}</p> @endforelse
                    @auth
                        @php($canReview = app(\App\Actions\Reviews\SubmitReview::class)->eligibility($island, auth()->user())->allowed())
                        @if ($canReview)
                            <form method="POST" action="{{ route('reviews.store', $island->slug) }}" class="mt-4 space-y-2" hx-boost="false">@csrf
                                <select name="rating" required class="field"><option value="">{{ __('Rating') }}</option>@foreach (range(5, 1) as $r)<option value="{{ $r }}">{{ $r }} ★</option>@endforeach</select>
                                <textarea name="body" rows="3" placeholder="{{ __('Share your experience') }}" class="field"></textarea><button class="btn-primary !py-2">{{ __('Submit review') }}</button></form>
                        @endif
                    @endauth</section>
            </div>

            <aside id="enquire" class="scroll-mt-24 lg:sticky lg:top-24 lg:self-start">
                <div class="rounded-2xl bg-white p-6 shadow-xl ring-1 ring-navy/10" x-data="{ tab: '{{ $isSale ? 'buy' : 'rent' }}' }">
                    @if ($isSale && $isRent)
                        <div class="mb-4 flex gap-2"><button class="btn-ghost !py-2 flex-1" :class="tab==='buy' && '!bg-navy !text-white'" @click="tab='buy'">{{ __('Buy') }}</button><button class="btn-ghost !py-2 flex-1" :class="tab==='rent' && '!bg-navy !text-white'" @click="tab='rent'">{{ __('Rent') }}</button></div>
                    @endif

                    @if (session('status'))<p class="mb-3 alert alert-success">{{ session('status') }}</p>@endif
                    @if ($errors->any())<ul class="mb-3 alert alert-error">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>@endif

                    @if ($isSale)
                        <div x-show="tab==='buy'">
                            <p class="text-xs uppercase tracking-wide text-navy/70">{{ __('Price') }}</p>
                            <p class="font-display text-3xl font-bold">{{ Currency::format((float) $island->sale_price, $island->sale_currency) }}</p>
                            @if ($island->pricePerHectare())<p class="text-sm text-navy/70">about {{ Currency::format($island->pricePerHectare(), $island->sale_currency) }} per hectare</p>@endif
                            @if ($cuts->isNotEmpty())<p class="mt-1 text-sm font-semibold text-success">Price reduced from {{ Currency::format((float) $cuts->first()->old_price, $island->sale_currency) }} on {{ $cuts->first()->created_at->format('j M Y') }}</p>@endif
                            <p class="mt-1 text-xs"><a class="underline" href="{{ route('cost-calculator', ['price' => (int) $island->sale_price]) }}">{{ __('Estimate the total cost of owning it') }}</a></p>
                            @if ($valuation)<p class="mt-2 rounded-xl bg-sand p-3 text-xs" data-valuation>{{ __('Similar listings suggest about') }} <strong>{{ Currency::format($valuation['low'], $valuation['currency']) }} to {{ Currency::format($valuation['high'], $valuation['currency']) }}</strong> for an island this size ({{ $valuation['count'] }} {{ $valuation['scope'] }}).
                                @if ($valuation['position'])This asking price is <strong>{{ $valuation['position'] }}</strong> that range.@endif <span class="text-navy/70">{{ __('Based only on asking prices on this site: not an appraisal. Get an independent valuation before you buy.') }}</span></p>@endif
                            @if ($island->priceChanges->isNotEmpty())<details class="mt-1 text-xs text-navy/70"><summary class="cursor-pointer">{{ __('Price history') }}</summary><ul class="mt-1">@foreach ($island->priceChanges->take(5) as $c)<li>{{ $c->created_at->format('j M Y') }}: {{ Currency::format((float) $c->old_price, $island->sale_currency) }} to {{ Currency::format((float) $c->new_price, $island->sale_currency) }}</li>@endforeach</ul></details>@endif
                            <details class="mt-4 text-sm" data-offer><summary class="cursor-pointer font-semibold underline decoration-gold">{{ __('Make an offer') }}</summary>
                                <form method="POST" action="{{ route('enquiries.store', $island->slug) }}" class="mt-3 space-y-2" hx-boost="false">@csrf <x-honeypot /><input type="hidden" name="type" value="offer">
                                    <div class="flex gap-2"><input name="offer_amount" type="number" min="1" step="any" required placeholder="{{ __('Your offer') }}" class="field" aria-label="{{ __('Your offer') }}"><select name="offer_currency" class="field w-28" aria-label="{{ __('Currency') }}">@foreach (\App\Support\Currency::SUPPORTED as $code)<option @selected($code === ($island->sale_currency ?? 'USD'))>{{ $code }}</option>@endforeach</select></div>
                                    <input name="name" required placeholder="{{ __('Your name') }}" class="field"><input name="email" type="email" required placeholder="{{ __('Email') }}" class="field">
                                    <textarea name="message" rows="2" required minlength="10" class="field" placeholder="Anything the host should know (conditions, timing)">I would like to make an offer on {{ $title }}.</textarea>
                                    <x-turnstile /><button class="btn-ghost w-full">{{ __('Send my offer') }}</button>
                                    <p class="text-xs text-navy/70">{{ __('An offer is a message to the host. It is not binding and no money is taken here. Never pay anything before an independent lawyer has checked the title.') }}</p></form></details>
                            <form method="POST" action="{{ route('enquiries.store', $island->slug) }}" class="mt-4 space-y-3" hx-boost="false">@csrf <x-honeypot />
                                <input type="hidden" name="type" value="buy">
                                <input name="name" value="{{ old('name', auth()->user()?->name) }}" placeholder="{{ __('Your name') }}" required class="field">
                                <input name="email" type="email" value="{{ old('email', auth()->user()?->email) }}" placeholder="{{ __('Email') }}" required class="field">
                                <input name="phone" placeholder="Phone (optional)" class="field">
                                <textarea name="message" rows="3" required minlength="10" placeholder="I am interested in {{ $title }}…" class="field">{{ old('message') }}</textarea>
                                <x-turnstile /><button class="btn-primary w-full">{{ __('Make enquiry') }}</button>
                            </form>
                        </div>
                    @endif

                    @if ($isRent)
                        <div x-show="tab==='rent'" x-data="rentCard(@js(['nightly' => $nightly, 'currency' => Currency::current(), 'blocked' => $blocked->map(fn ($b) => ['from' => $b['from'], 'to' => $b['to']])->all(), 'minNights' => $island->min_nights]))">
                            <p class="text-xs uppercase tracking-wide text-navy/70">{{ __('From') }}</p>
                            <p class="font-display text-3xl font-bold">{{ Currency::format((float) $island->rent_price_night, $island->rent_currency) }}<span class="text-base font-normal"> / night</span></p>
                            @if ($island->rent_price_month)<p class="text-sm text-navy/70">Long stay: {{ Currency::format((float) $island->rent_price_month, $island->rent_currency) }} per month</p>@endif
                            @if ($island->seasonalPrices->isNotEmpty())<details class="mt-1 text-xs text-navy/70"><summary class="cursor-pointer">{{ __('Seasonal prices') }}</summary><ul class="mt-1">@foreach ($island->seasonalPrices as $sp)<li>{{ $sp->label }}: {{ $sp->date_from->format('j M Y') }} to {{ $sp->date_to->format('j M Y') }}, {{ Currency::format((float) $sp->price_night, $island->rent_currency) }} / night</li>@endforeach</ul></details>@endif
                            <form method="POST" action="{{ route('enquiries.store', $island->slug) }}" class="mt-4 space-y-3" hx-boost="false">@csrf <x-honeypot />
                                <input type="hidden" name="type" value="rent"><input type="hidden" name="check_in" :value="checkIn"><input type="hidden" name="check_out" :value="checkOut">
                                <input x-ref="range" placeholder="{{ __('Select dates') }}" readonly class="field" aria-label="{{ __('Dates') }}">
                                <input name="guests" type="number" x-model="guests" min="1" max="{{ $island->max_guests ?? 100 }}" class="field" aria-label="{{ __('Guests') }}">
                                <p x-show="estimate" x-cloak class="rounded-xl bg-sand p-3 text-sm">{{ __('Estimate:') }} <strong x-text="estimate"></strong> for <span x-text="nights"></span> nights</p>
                                <p x-show="tooShort" x-cloak class="text-sm text-danger">Minimum stay is {{ $island->min_nights }} nights.</p>
                                <input name="name" value="{{ old('name', auth()->user()?->name) }}" placeholder="{{ __('Your name') }}" required class="field">
                                <input name="email" type="email" value="{{ old('email', auth()->user()?->email) }}" placeholder="{{ __('Email') }}" required class="field">
                                <textarea name="message" rows="3" required minlength="10" placeholder="{{ __('Tell the host about your trip…') }}" class="field">{{ old('message') }}</textarea>
                                <x-turnstile /><button class="btn-primary w-full" :disabled="!nights || tooShort">{{ __('Request to book') }}</button>
                                <p class="text-xs text-navy/70">{{ __('No payment is taken on this site. The host will confirm availability.') }}</p>
                            </form>
                        </div>
                    @endif
                </div>
                <details class="mt-3 text-sm"><summary class="cursor-pointer text-navy/70">{{ __('Report this listing') }}</summary>
                    <form method="POST" action="{{ route('enquiries.store', $island->slug) }}" class="mt-2 space-y-2" hx-boost="false">@csrf <x-honeypot />
                        <input type="hidden" name="type" value="report"><input name="name" placeholder="{{ __('Your name') }}" required class="field"><input name="email" type="email" placeholder="{{ __('Email') }}" required class="field">
                        <textarea name="message" rows="2" required minlength="10" placeholder="{{ __('What is wrong with this listing?') }}" class="field"></textarea><button class="btn-ghost !py-2 w-full">{{ __('Send report') }}</button></form></details>
            </aside>
        </div>

        <div class="fixed inset-x-0 bottom-0 z-30 border-t border-navy/10 bg-white/95 p-3 shadow-2xl backdrop-blur lg:hidden">
            <a href="#enquire" class="btn-primary w-full">{{ $isRent && ! $isSale ? 'Request to book' : 'Make enquiry' }}</a></div>

        @if ($similar->isNotEmpty())
            <section class="mt-16"><h2 class="text-2xl font-semibold">{{ __('Similar islands') }}</h2><div class="gold-rule my-3"></div>
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">@foreach ($similar as $s)<x-island-card :island="$s" />@endforeach</div></section>
        @endif
    </div>
</x-app-layout>
