@php
    $heading = $landingHeading ?? match ($listing) { 'sale' => __('Private islands for sale'), 'rent' => __('Private islands to rent'), default => __('All private islands') };
    $amenityLabels = \App\Support\IslandVocab::AMENITIES;
    $action = match ($listing) { 'sale' => route('islands.buy'), 'rent' => route('islands.rent'), default => route('islands.index') };
    $query = request()->query();
    $without = function (string $key, ?string $value = null) use ($query, $action): string {
        if ($value !== null && is_array($query[$key] ?? null)) {
            $query[$key] = array_values(array_diff($query[$key], [$value]));
        } else {
            unset($query[$key]);
        }
        unset($query['page']);
        $query = array_filter($query, fn ($v) => $v !== [] && $v !== '' && $v !== null);

        return $action.($query ? '?'.http_build_query($query) : '');
    };
    $money = fn ($n) => number_format((float) $n).' '.\App\Support\Currency::current();
    $size = fn ($n) => (float) $n.' '.\App\Support\Area::current();
    $tags = [];
    if (! empty($filters['q'])) { $tags[] = ['“'.$filters['q'].'”', $without('q')]; }
    if (! empty($filters['country'])) { $tags[] = [$countries->firstWhere('code', $filters['country'])?->name ?? $filters['country'], $without('country')]; }
    foreach ([['min_price', __('From'), $money], ['max_price', __('Up to'), $money], ['min_ha', __('From'), $size], ['max_ha', __('Up to'), $size]] as [$k, $word, $fmt]) {
        if (! empty($filters[$k])) { $tags[] = [$word.' '.$fmt($filters[$k]), $without($k)]; }
    }
    if (! empty($filters['max_airport_minutes'])) { $tags[] = [__('Airport within :n min', ['n' => $filters['max_airport_minutes']]), $without('max_airport_minutes')]; }
    if (! empty($filters['max_airport_km'])) { $tags[] = [__('Airport within :n km', ['n' => $filters['max_airport_km']]), $without('max_airport_km')]; }
    if (! empty($filters['tour'])) { $tags[] = [__('Virtual tour available'), $without('tour')]; }
    if (! empty($filters['island_type'])) { $tags[] = [__(ucfirst($filters['island_type'])), $without('island_type')]; }
    if (! empty($filters['ownership_type'])) { $tags[] = [__(\App\Support\IslandVocab::OWNERSHIP_TYPES[$filters['ownership_type']] ?? ucwords(str_replace('_', ' ', $filters['ownership_type']))), $without('ownership_type')]; }
    foreach ($filters['amenities'] ?? [] as $a) { $tags[] = [__($amenityLabels[$a] ?? $a), $without('amenities', $a)]; }
    $sorts = ['featured' => __('Featured first'), 'newest' => __('Newest'), 'price_asc' => __('Price: low to high'), 'price_desc' => __('Price: high to low'), 'size_desc' => __('Largest'), 'ppha_asc' => __('Price per hectare')];
    $sorted = $filters['sort'] ?? 'featured';
@endphp
<x-app-layout :title="$heading" :description="$landingIntro ?? $heading.'. Filter by country, price, size, ownership and amenities.'" :schema="['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')], ['@type' => 'ListItem', 'position' => 2, 'name' => $heading]]]">
    <div class="mx-auto max-w-7xl px-4 py-5 sm:px-6 lg:py-10" @pageshow.window="loading = false" @keydown.escape.window="if (filters) { filters = false; $refs.filtersBtn?.focus() }" x-data="{ view: 'grid', filters: false, loading: false, addSaveFields(f, name, alerts, listing) { for (const [k, v] of Object.entries({ _token: '{{ csrf_token() }}', name, email_alerts: alerts ? 1 : 0, listing })) { const i = document.createElement('input'); i.type = 'hidden'; i.name = k; i.value = v; f.appendChild(i); } } }">
        <nav aria-label="{{ __('Breadcrumb') }}" class="text-xs text-navy/70 -my-3 [&_a]:inline-block [&_a]:py-3.5"><a href="{{ route('home') }}">{{ __('Home') }}</a> / {{ $heading }}</nav>
        <div class="mt-2 flex flex-wrap items-end justify-between gap-3 lg:mt-4 lg:gap-4">
            <div><h1 class="text-balance text-3xl font-bold lg:text-4xl">{{ $heading }}</h1><div class="gold-rule mt-3 max-lg:hidden"></div>
                <p class="mt-1 text-sm text-navy/70 lg:mt-3">{{ __(':n islands', ['n' => $islands->total()]) }}</p></div>
            <div class="flex gap-2">
                <button class="btn-ghost !py-2 lg:hidden" x-ref="filtersBtn" :aria-expanded="filters" aria-controls="filter-form" @click="filters = !filters">{{ __('Filters') }}</button>
                <button class="btn-ghost !py-2" :class="view === 'grid' ? '!bg-navy !text-white' : ''" :aria-pressed="view === 'grid'" @click="view = 'grid'">{{ __('Grid') }}</button>
                <button class="btn-ghost !py-2" :class="view === 'map' ? '!bg-navy !text-white' : ''" :aria-pressed="view === 'map'" @click="view = 'map'; $dispatch('map-show')">{{ __('Map') }}</button>
            </div>
        </div>

        <div class="mt-4 grid gap-4 lg:mt-8 lg:grid-cols-[18rem_1fr] lg:gap-8">
            <noscript><style>#filter-form { display: block !important }</style></noscript>
            <form method="GET" action="{{ $action }}" aria-label="{{ __('Filter islands') }}" @submit="loading = true" id="filter-form" x-effect="document.body.classList.toggle('overflow-hidden', filters && window.innerWidth < 1024); if (filters && window.innerWidth < 1024) { $nextTick(() => $el.querySelector('input, select')?.focus()) }" class="space-y-4 text-sm max-lg:hidden lg:sticky lg:top-24 lg:self-start" :class="filters ? 'max-lg:!block max-lg:fixed max-lg:inset-0 max-lg:z-50 max-lg:overflow-y-auto max-lg:bg-white max-lg:p-4 max-lg:pb-28' : 'hidden lg:block'">
                <div class="flex items-center justify-between lg:hidden"><p class="font-display text-2xl">{{ __('Filters') }}</p><button type="button" class="btn-ghost !py-1.5" @click="filters = false">{{ __('Close') }}</button></div>
                <label class="block font-semibold">{{ __('Search') }}<span class="block font-normal"><input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('Search name, region, city') }}" class="field mt-1"></span></label>
                <label class="block font-semibold">{{ __('Country') }}<span class="block font-normal"><select name="country" class="field mt-1"><option value="">{{ __('All countries') }}</option>
                    @foreach ($countries as $c)<option value="{{ $c->code }}" @selected(($filters['country'] ?? '') === $c->code)>{{ $c->name }}</option>@endforeach</select></span></label>
                <p class="mb-3 text-sm"><a class="underline" href="{{ route('matchmaker') }}">{{ __('Not sure? Find my island') }}</a></p>
        <fieldset><legend class="mb-1 text-xs font-semibold uppercase tracking-wide text-navy/70">{{ __('Price') }} ({{ \App\Support\Currency::current() }})</legend>
                    <div class="grid grid-cols-2 gap-2">
                        <input name="min_price" type="number" min="0" value="{{ $filters['min_price'] ?? '' }}" placeholder="{{ __('Min') }}" aria-label="{{ __('Min price') }}" class="field">
                        <input name="max_price" type="number" min="0" value="{{ $filters['max_price'] ?? '' }}" placeholder="{{ __('Max') }}" aria-label="{{ __('Max price') }}" class="field"></div></fieldset>
                <fieldset><legend class="mb-1 text-xs font-semibold uppercase tracking-wide text-navy/70">{{ __('Size') }} ({{ \App\Support\Area::current() }})</legend>
                    <div class="grid grid-cols-2 gap-2">
                        <input name="min_ha" type="number" min="0" step="any" value="{{ $filters['min_ha'] ?? '' }}" placeholder="{{ __('Min') }}" aria-label="{{ __('Min ha') }}" class="field">
                        <input name="max_ha" type="number" min="0" step="any" value="{{ $filters['max_ha'] ?? '' }}" placeholder="{{ __('Max') }}" aria-label="{{ __('Max ha') }}" class="field"></div></fieldset>
                <details @if (! empty($filters['max_airport_minutes']) || ! empty($filters['max_airport_km']) || ! empty($filters['tour'])) open @endif class="rounded-xl border border-navy/10 p-3"><summary class="cursor-pointer text-xs font-semibold uppercase tracking-wide text-navy/70">{{ __('More filters') }}</summary>
                    <p class="mt-3 mb-1 text-xs text-navy/70">{{ __('Distance to an airport') }}</p>
                    <div class="grid grid-cols-2 gap-2">
                        <input name="max_airport_minutes" type="number" min="1" value="{{ $filters['max_airport_minutes'] ?? '' }}" placeholder="{{ __('Minutes') }}" class="field" aria-label="{{ __('Minutes from airport') }}">
                        <input name="max_airport_km" type="number" min="0" step="any" value="{{ $filters['max_airport_km'] ?? '' }}" placeholder="{{ __('Km') }}" class="field" aria-label="{{ __('Maximum distance to an airport in kilometres') }}"></div>
                    <label class="mt-3 flex items-center gap-2 text-sm"><input type="checkbox" name="tour" value="1" @checked(! empty($filters['tour']))> {{ __('Virtual tour available') }}</label>
                    @if (! empty($filters['bbox']))<input type="hidden" name="bbox" value="{{ $filters['bbox'] }}">@endif
                </details>
                <label class="block font-semibold">{{ __('Island type') }}<span class="block font-normal"><select name="island_type" class="field mt-1"><option value="">{{ __('Any island type') }}</option>
                    @foreach (array_keys(\App\Support\IslandVocab::ISLAND_TYPES) as $t)<option value="{{ $t }}" @selected(($filters['island_type'] ?? '') === $t)>{{ __(ucfirst($t)) }}</option>@endforeach</select></span></label>
                <label class="block font-semibold">{{ __('Ownership') }}<span class="block font-normal"><select name="ownership_type" class="field mt-1"><option value="">{{ __('Any ownership') }}</option>
                    @foreach (array_keys(\App\Support\IslandVocab::OWNERSHIP_TYPES) as $t)<option value="{{ $t }}" @selected(($filters['ownership_type'] ?? '') === $t)>{{ __(\App\Support\IslandVocab::OWNERSHIP_TYPES[$t] ?? ucwords(str_replace('_', ' ', $t))) }}</option>@endforeach</select></span></label>
                @if ($listing === 'rent')
                    <div class="grid grid-cols-2 gap-2">
                        <input name="check_in" type="date" value="{{ $filters['check_in'] ?? '' }}" class="field" aria-label="{{ __('Check in') }}">
                        <input name="check_out" type="date" value="{{ $filters['check_out'] ?? '' }}" class="field" aria-label="{{ __('Check out') }}">
                    </div>
                    <label class="block font-semibold">{{ __('Guests') }}<span class="block font-normal"><input name="guests" type="number" min="1" value="{{ $filters['guests'] ?? '' }}" placeholder="{{ __('Guests') }}" class="field mt-1"></span></label>
                @endif
                <fieldset><legend class="mb-1 font-semibold">{{ __('Amenities') }}</legend>
                    <div class="grid grid-cols-2 gap-1">@foreach ($amenityLabels as $key => $label)
                        <label class="flex min-h-11 items-center gap-2"><input type="checkbox" name="amenities[]" value="{{ $key }}" @checked(in_array($key, $filters['amenities'] ?? []))> {{ __($label) }}</label>@endforeach</div></fieldset>
                <input type="hidden" name="sort" value="{{ $sorted }}">
                <div class="max-lg:fixed max-lg:inset-x-0 max-lg:bottom-0 max-lg:z-50 max-lg:border-t max-lg:border-navy/10 max-lg:bg-white max-lg:p-4"><button class="btn-primary w-full">{{ __('Apply filters') }}</button></div>
                @auth
                    <details class="rounded-xl bg-sand p-3"><summary class="cursor-pointer font-semibold">{{ __('Save this search') }}</summary>
                        <div class="mt-3 space-y-2" x-data="{ name: '' }">
                            <input x-model="name" placeholder="{{ __('Name this search') }}" class="field">
                            <label class="flex items-center gap-2 text-xs"><input type="checkbox" x-ref="alerts" checked> {{ __('Email me new matches') }}</label>
                            <button type="submit" class="btn-ghost !py-2 w-full" formmethod="POST" formaction="{{ route('searches.store') }}" hx-boost="false"
                                    @click="addSaveFields($el.form, name, $refs.alerts.checked, '{{ $listing }}')">{{ __('Save') }}</button>
                        </div></details>
                @else
                    <div class="rounded-xl bg-sand p-3 text-xs"><p class="font-semibold">{{ __('Get emailed when new islands match') }}</p><p class="mt-1 text-navy/80">{{ __('Save this search and we email you when a new listing matches. Free, and you can stop any time.') }}</p><a class="btn-ghost mt-2 w-full !py-2" href="{{ route('login') }}">{{ __('Log in to save this search') }}</a></div>
                @endauth
            </form>

            <div class="min-w-0">
                <div x-show="view === 'grid'" class="mb-5 space-y-3 max-lg:sticky max-lg:top-16 max-lg:z-20 max-lg:-mx-4 max-lg:bg-white/95 max-lg:px-4 max-lg:py-2 max-lg:backdrop-blur">
                    <nav class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1 [scrollbar-width:none] lg:flex-wrap" aria-label="{{ __('Sort by') }}">
                        @foreach ($sorts as $k => $l)
                            <a href="{{ request()->fullUrlWithQuery(['sort' => $k, 'page' => null]) }}" @click="loading = true" @if ($sorted === $k) aria-current="true" @endif class="inline-flex min-h-11 flex-none items-center rounded-full px-4 text-sm font-semibold transition-colors {{ $sorted === $k ? 'bg-navy text-white' : 'bg-sand text-navy hover:bg-navy/10' }}">{{ $l }}</a>
                        @endforeach
                    </nav>
                    @if ($tags)
                        <ul class="flex flex-wrap items-center gap-2" aria-label="{{ __('Active filters') }}">
                            @foreach ($tags as [$label, $url])
                                <li><a href="{{ $url }}" @click="loading = true" aria-label="{{ __('Remove filter: :label', ['label' => $label]) }}" class="inline-flex min-h-9 items-center gap-2 rounded-full border border-navy/20 bg-white px-3 text-xs font-semibold transition-colors hover:bg-sand">{{ $label }}<span aria-hidden="true" class="text-navy/60">✕</span></a></li>
                            @endforeach
                            <li><a href="{{ $action }}" @click="loading = true" class="inline-flex min-h-9 items-center px-2 text-xs font-semibold text-teal-ink underline">{{ __('Clear all filters') }}</a></li>
                        </ul>
                    @endif
                </div>
                <div x-show="view === 'grid'">
                    <div x-show="loading" x-cloak class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3" aria-hidden="true">
                        @foreach (range(1, 6) as $n)<div class="card overflow-hidden"><div class="skeleton aspect-[4/3] !rounded-none motion-reduce:animate-none"></div><div class="space-y-3 p-4"><div class="skeleton h-4 w-2/3 motion-reduce:animate-none"></div><div class="skeleton h-4 w-1/3 motion-reduce:animate-none"></div></div></div>@endforeach
                    </div>
                    <div x-show="! loading">
                    @if ($islands->isEmpty())
                        <div class="rounded-2xl bg-sand p-10 text-center">
                            <p class="font-display text-2xl">{{ __('No islands match these filters. Try widening your search.') }}</p>
                            <p class="mt-2 text-sm text-navy/70">{{ __('Try removing a filter, or start again with all islands.') }}</p>
                            <div class="mt-6 flex flex-wrap justify-center gap-3">
                                @if ($tags)<a class="btn-primary" href="{{ $action }}">{{ __('Clear all filters') }}</a>@endif
                                @foreach (array_slice($tags, 0, 2) as [$label, $url])<a class="btn-ghost" href="{{ $url }}">{{ __('Remove filter: :label', ['label' => $label]) }}</a>@endforeach
                                <a class="btn-ghost" href="{{ route('matchmaker') }}">{{ __('Find my island') }}</a>
                            </div>
                        </div>
                    @else
                        <x-verify-note class="mb-4" />
                        <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">@include('islands.partials.cards')</div>
                    @endif
                    </div>
                </div>
                <p x-show="view === 'map'" x-cloak class="mb-2 flex flex-wrap gap-4 text-xs"><span><span class="inline-block h-3 w-3 rounded-full bg-teal-ink"></span> {{ __('Freehold or Torrens title') }}</span><span><span class="inline-block h-3 w-3 rounded-full bg-gold"></span> {{ __('Leasehold') }}</span><span><span class="inline-block h-3 w-3 rounded-full bg-navy/50"></span> {{ __('Other or not stated') }}</span></p>
                <div x-show="view === 'map'" x-cloak x-data="islandMap(@js($markers), false, @js(['map' => __('Map'), 'satellite' => __('Satellite')]))" @map-show.window="refresh()" class="h-[70vh] overflow-hidden rounded-2xl ring-1 ring-navy/10">
                    <div class="relative h-full w-full"><div x-ref="map" class="h-full w-full"></div>
                        <div class="absolute left-3 top-3 z-[500] flex flex-wrap gap-2"><button type="button" @click="searchArea()" class="btn-primary !py-2 shadow">{{ __('Search this area') }}</button>
                            @if (! empty($filters['bbox']))<a href="{{ request()->fullUrlWithoutQuery(['bbox', 'page']) }}" class="btn-ghost bg-white !py-2 shadow">{{ __('Clear area') }}</a>@endif</div></div>
                </div>
            </div>
        </div>
        @guest
            <section class="mt-12 rounded-2xl bg-sand p-6" data-search-alerts aria-label="{{ __('Get new islands by email') }}">
                <h2 class="text-xl font-semibold">{{ __('Get new islands by email') }}</h2>
                <p class="mt-1 text-sm text-navy/80">{{ __('We send new islands for sale and price drops, about once a week. Confirm by email; unsubscribe at any time.') }}</p>
                <form method="POST" action="{{ route('newsletter.subscribe') }}" hx-boost="false" class="mt-3 flex max-w-xl flex-wrap items-end gap-3">@csrf <x-honeypot />
                    <x-field name="email" :label="__('Your email')" type="email" required maxlength="190" autocomplete="email" wrap="flex-1" />
                    <x-turnstile /><button class="btn-primary">{{ __('Send me new islands') }}</button></form>
                @if (app(\App\Settings\PanelSettings::class)->buyer_guide_pdf)<p class="mt-3 text-sm"><a class="underline" href="{{ route('buyer-guide') }}">{{ __('Get the free buying guide') }}</a></p>@endif
            </section>
        @endguest
        <p class="mt-12 border-t border-navy/10 pt-4 flex flex-wrap gap-x-4 gap-y-1 text-xs text-navy/70"><span>{{ __('Browse by:') }}</span>@foreach (\App\Support\IslandVocab::ISLAND_TYPES as $k => $l)<a href="{{ route('islands.type', $k) }}" class="inline-flex min-h-7 items-center underline">{{ __($l) }}</a>@endforeach @foreach (\App\Http\Controllers\Web\IslandController::BUDGETS as $b)<a href="{{ route('islands.under', $b) }}" class="inline-flex min-h-7 items-center underline">{{ __('Under :price', ['price' => '$'.number_format((int) $b)]) }}</a>@endforeach</p>
    </div>
</x-app-layout>
