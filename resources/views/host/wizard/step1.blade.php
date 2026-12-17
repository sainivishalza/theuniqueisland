<x-wizard :island="$island" :step="$step" :steps="$steps">
    <fieldset><legend class="mb-1 text-sm font-semibold">Listing type</legend><div class="flex gap-4 text-sm">@foreach (['sale' => 'For sale', 'rent' => 'For rent', 'both' => 'Sale and rent'] as $k => $l)<label class="flex items-center gap-2"><input type="radio" name="listing_type" value="{{ $k }}" @checked(old('listing_type', $island->listing_type) === $k)> {{ $l }}</label>@endforeach</div></fieldset>
    <input name="title" value="{{ old('title', $island->getTranslation('title', 'en') === 'Untitled island' ? '' : $island->getTranslation('title', 'en')) }}" placeholder="Island name" required class="w-full rounded-xl border-navy/20">
    <select name="country_code" required class="w-full rounded-xl border-navy/20"><option value="">Country</option>@foreach ($countries as $c)<option value="{{ $c->code }}" @selected(old('country_code', $island->country_code) === $c->code)>{{ $c->flag }} {{ $c->name }}</option>@endforeach</select>
    <div class="grid gap-3 sm:grid-cols-2"><input name="region" value="{{ old('region', $island->region) }}" placeholder="Region / province" class="rounded-xl border-navy/20"><input name="nearest_city" value="{{ old('nearest_city', $island->nearest_city) }}" placeholder="Nearest city" class="rounded-xl border-navy/20"></div>
    <div x-data="pinMap({{ $island->lat ?? 'null' }}, {{ $island->lng ?? 'null' }})">
        <p class="mb-2 text-sm font-semibold">Click the map to drop a pin on your island</p>
        <div x-ref="map" class="h-72 overflow-hidden rounded-2xl ring-1 ring-navy/10"></div>
        <div class="mt-2 grid grid-cols-2 gap-3"><input name="lat" x-model="lat" placeholder="Latitude" required class="rounded-xl border-navy/20"><input name="lng" x-model="lng" placeholder="Longitude" required class="rounded-xl border-navy/20"></div>
    </div>
</x-wizard>
