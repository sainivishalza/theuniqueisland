@php
    $heading = match ($listing) { 'sale' => 'Private islands for sale', 'rent' => 'Private islands to rent', default => 'All private islands' };
    $amenityLabels = \App\Filament\Resources\Islands\Schemas\IslandForm::AMENITIES;
    $action = match ($listing) { 'sale' => route('islands.buy'), 'rent' => route('islands.rent'), default => route('islands.index') };
@endphp
<x-app-layout :title="$heading" :description="$heading.'. Filter by country, price, size, ownership and amenities.'">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6" x-data="{ view: 'grid', filters: false, addSaveFields(f, name, alerts, listing) { for (const [k, v] of Object.entries({ _token: '{{ csrf_token() }}', name, email_alerts: alerts ? 1 : 0, listing })) { const i = document.createElement('input'); i.type = 'hidden'; i.name = k; i.value = v; f.appendChild(i); } } }">
        <nav aria-label="Breadcrumb" class="text-xs text-navy/70"><a href="{{ route('home') }}">Home</a> / {{ $heading }}</nav>
        <div class="mt-2 flex flex-wrap items-end justify-between gap-4">
            <div><h1 class="text-4xl font-bold">{{ $heading }}</h1><div class="gold-rule mt-3"></div>
                <p class="mt-3 text-sm text-navy/70">{{ $islands->total() }} islands</p></div>
            <div class="flex gap-2">
                <button class="btn-ghost !py-2 lg:hidden" @click="filters = !filters">Filters</button>
                <button class="btn-ghost !py-2" :class="view === 'grid' ? '!bg-navy !text-white' : ''" :aria-pressed="view === 'grid'" @click="view = 'grid'">Grid</button>
                <button class="btn-ghost !py-2" :class="view === 'map' ? '!bg-navy !text-white' : ''" :aria-pressed="view === 'map'" @click="view = 'map'; $dispatch('map-show')">Map</button>
            </div>
        </div>

        <div class="mt-8 grid gap-8 lg:grid-cols-[18rem_1fr]">
            <form method="GET" action="{{ $action }}" aria-label="Filter islands" class="space-y-4 text-sm lg:sticky lg:top-24 lg:self-start" :class="filters ? '' : 'hidden lg:block'">
                <input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search name, region, city" class="w-full rounded-xl border-navy/20">
                <select name="country" class="w-full rounded-xl border-navy/20"><option value="">All countries</option>
                    @foreach ($countries as $c)<option value="{{ $c->code }}" @selected(($filters['country'] ?? '') === $c->code)>{{ $c->flag }} {{ $c->name }}</option>@endforeach</select>
                <div class="grid grid-cols-2 gap-2">
                    <input name="min_price" type="number" min="0" value="{{ $filters['min_price'] ?? '' }}" placeholder="Min {{ $listing === 'rent' ? 'night' : 'price' }} (native)" class="rounded-xl border-navy/20">
                    <input name="max_price" type="number" min="0" value="{{ $filters['max_price'] ?? '' }}" placeholder="Max" class="rounded-xl border-navy/20">
                    <input name="min_ha" type="number" min="0" step="any" value="{{ $filters['min_ha'] ?? '' }}" placeholder="Min ha" class="rounded-xl border-navy/20">
                    <input name="max_ha" type="number" min="0" step="any" value="{{ $filters['max_ha'] ?? '' }}" placeholder="Max ha" class="rounded-xl border-navy/20">
                </div>
                <select name="island_type" class="w-full rounded-xl border-navy/20"><option value="">Any island type</option>
                    @foreach (['ocean', 'lake', 'river', 'atoll', 'coastal'] as $t)<option value="{{ $t }}" @selected(($filters['island_type'] ?? '') === $t)>{{ ucfirst($t) }}</option>@endforeach</select>
                <select name="ownership_type" class="w-full rounded-xl border-navy/20"><option value="">Any ownership</option>
                    @foreach (['freehold', 'torrens_title', 'tax_declaration', 'leasehold', 'corporation', 'other'] as $t)<option value="{{ $t }}" @selected(($filters['ownership_type'] ?? '') === $t)>{{ ucwords(str_replace('_', ' ', $t)) }}</option>@endforeach</select>
                @if ($listing === 'rent')
                    <div class="grid grid-cols-2 gap-2">
                        <input name="check_in" type="date" value="{{ $filters['check_in'] ?? '' }}" class="rounded-xl border-navy/20" aria-label="Check in">
                        <input name="check_out" type="date" value="{{ $filters['check_out'] ?? '' }}" class="rounded-xl border-navy/20" aria-label="Check out">
                    </div>
                    <input name="guests" type="number" min="1" value="{{ $filters['guests'] ?? '' }}" placeholder="Guests" class="w-full rounded-xl border-navy/20">
                @endif
                <fieldset><legend class="mb-1 font-semibold">Amenities</legend>
                    <div class="grid grid-cols-2 gap-1">@foreach ($amenityLabels as $key => $label)
                        <label class="flex min-h-11 items-center gap-2"><input type="checkbox" name="amenities[]" value="{{ $key }}" @checked(in_array($key, $filters['amenities'] ?? []))> {{ $label }}</label>@endforeach</div></fieldset>
                <select name="sort" class="w-full rounded-xl border-navy/20">
                    @foreach (['featured' => 'Featured first', 'newest' => 'Newest', 'price_asc' => 'Price low to high', 'price_desc' => 'Price high to low', 'size_desc' => 'Largest'] as $k => $l)
                        <option value="{{ $k }}" @selected(($filters['sort'] ?? 'featured') === $k)>{{ $l }}</option>@endforeach</select>
                <button class="btn-primary w-full">Apply filters</button>
                @auth
                    <details class="rounded-xl bg-sand p-3"><summary class="cursor-pointer font-semibold">Save this search</summary>
                        <div class="mt-3 space-y-2" x-data="{ name: '' }">
                            <input x-model="name" placeholder="Name this search" class="w-full rounded-xl border-navy/20">
                            <label class="flex items-center gap-2 text-xs"><input type="checkbox" x-ref="alerts" checked> Email me new matches</label>
                            <button type="submit" class="btn-ghost !py-2 w-full" formmethod="POST" formaction="{{ route('searches.store') }}" hx-boost="false"
                                    @click="addSaveFields($el.form, name, $refs.alerts.checked, '{{ $listing }}')">Save</button>
                        </div></details>
                @else
                    <p class="text-xs text-navy/70"><a class="underline" href="{{ route('login') }}">Log in</a> to save this search and get email alerts.</p>
                @endauth
            </form>

            <div>
                <div x-show="view === 'grid'">
                    @if ($islands->isEmpty())
                        <p class="rounded-2xl bg-sand p-10 text-center">No islands match these filters. Try widening your search.</p>
                    @else
                        <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">@include('islands.partials.cards')</div>
                    @endif
                </div>
                <div x-show="view === 'map'" x-cloak x-data="islandMap(@js($markers))" @map-show.window="refresh()" class="h-[70vh] overflow-hidden rounded-2xl ring-1 ring-navy/10">
                    <div x-ref="map" class="h-full w-full"></div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
