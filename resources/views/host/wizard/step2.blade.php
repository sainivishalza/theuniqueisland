<x-wizard :island="$island" :step="$step" :steps="$steps">
    <div class="grid gap-3 sm:grid-cols-2">
        <input name="area_ha" type="number" step="any" min="0" value="{{ old('area_ha', $island->area_ha) }}" placeholder="{{ __('Area (hectares)') }}" required class="field">
        <select name="island_type" aria-label="{{ __('Island type') }}" required class="field"><option value="">{{ __('Island type') }}</option>@foreach (array_keys(\App\Support\IslandVocab::ISLAND_TYPES) as $t)<option value="{{ $t }}" @selected(old('island_type', $island->island_type) === $t)>{{ ucfirst($t) }}</option>@endforeach</select>
        <select name="ownership_type" aria-label="{{ __('Ownership') }}" required class="field"><option value="">{{ __('Ownership / title type') }}</option>@foreach (array_keys(\App\Support\IslandVocab::OWNERSHIP_TYPES) as $t)<option value="{{ $t }}" @selected(old('ownership_type', $island->ownership_type) === $t)>{{ ucwords(str_replace('_', ' ', $t)) }}</option>@endforeach</select>
        <input name="lease_years" type="number" value="{{ old('lease_years', $island->lease_years) }}" placeholder="{{ __('Lease years (if leasehold)') }}" class="field">
        <input name="bedrooms" type="number" min="0" value="{{ old('bedrooms', $island->bedrooms) }}" placeholder="{{ __('Bedrooms') }}" class="field">
        <input name="bathrooms" type="number" min="0" value="{{ old('bathrooms', $island->bathrooms) }}" placeholder="{{ __('Bathrooms') }}" class="field">
        <input name="max_guests" type="number" min="1" value="{{ old('max_guests', $island->max_guests) }}" placeholder="{{ __('Max guests') }}" class="field">
        <input name="distance_to_city_km" type="number" step="any" value="{{ old('distance_to_city_km', $island->distance_to_city_km) }}" placeholder="{{ __('Distance to nearest city (km)') }}" class="field">
        <input name="nearest_airport" value="{{ old('nearest_airport', $island->nearest_airport) }}" maxlength="120" placeholder="{{ __('Nearest airport (name)') }}" class="field">
        <input name="airport_distance_km" type="number" step="any" min="0" value="{{ old('airport_distance_km', $island->airport_distance_km) }}" placeholder="{{ __('Distance to the airport (km)') }}" class="field">
        <input name="airport_minutes" type="number" min="1" value="{{ old('airport_minutes', $island->airport_minutes) }}" placeholder="{{ __('Travel time from the airport (minutes)') }}" class="field">
        <input name="boat_access" value="{{ old('boat_access', $island->boat_access) }}" maxlength="160" placeholder="{{ __('How you get there (e.g. 40 min by boat from the pier)') }}" class="field sm:col-span-2">
        <input name="climate" value="{{ old('climate', $island->climate) }}" maxlength="160" placeholder="{{ __('Climate (e.g. tropical, dry season November to April)') }}" class="field sm:col-span-2">
    </div>
    <fieldset><legend class="mb-1 text-sm font-semibold">{{ __('Amenities') }}</legend><div class="grid grid-cols-2 gap-1 text-sm sm:grid-cols-3">@foreach (\App\Support\IslandVocab::AMENITIES as $k => $l)<label class="flex items-center gap-2"><input type="checkbox" name="amenities[]" value="{{ $k }}" @checked(in_array($k, old('amenities', $island->amenities ?? [])))> {{ $l }}</label>@endforeach</div></fieldset>
    <p class="rounded-xl bg-gold/10 p-3 text-sm">{{ __('Be accurate about ownership. A tax declaration is not a title: say so plainly, because buyers are shown a warning either way.') }}</p>
</x-wizard>
