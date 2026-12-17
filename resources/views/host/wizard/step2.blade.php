<x-wizard :island="$island" :step="$step" :steps="$steps">
    <div class="grid gap-3 sm:grid-cols-2">
        <input name="area_ha" type="number" step="any" min="0" value="{{ old('area_ha', $island->area_ha) }}" placeholder="Area (hectares)" required class="rounded-xl border-navy/20">
        <select name="island_type" required class="rounded-xl border-navy/20"><option value="">Island type</option>@foreach (['ocean', 'lake', 'river', 'atoll', 'coastal'] as $t)<option value="{{ $t }}" @selected(old('island_type', $island->island_type) === $t)>{{ ucfirst($t) }}</option>@endforeach</select>
        <select name="ownership_type" required class="rounded-xl border-navy/20"><option value="">Ownership / title type</option>@foreach (['freehold', 'torrens_title', 'tax_declaration', 'leasehold', 'corporation', 'other'] as $t)<option value="{{ $t }}" @selected(old('ownership_type', $island->ownership_type) === $t)>{{ ucwords(str_replace('_', ' ', $t)) }}</option>@endforeach</select>
        <input name="lease_years" type="number" value="{{ old('lease_years', $island->lease_years) }}" placeholder="Lease years (if leasehold)" class="rounded-xl border-navy/20">
        <input name="bedrooms" type="number" min="0" value="{{ old('bedrooms', $island->bedrooms) }}" placeholder="Bedrooms" class="rounded-xl border-navy/20">
        <input name="bathrooms" type="number" min="0" value="{{ old('bathrooms', $island->bathrooms) }}" placeholder="Bathrooms" class="rounded-xl border-navy/20">
        <input name="max_guests" type="number" min="1" value="{{ old('max_guests', $island->max_guests) }}" placeholder="Max guests" class="rounded-xl border-navy/20">
        <input name="distance_to_city_km" type="number" step="any" value="{{ old('distance_to_city_km', $island->distance_to_city_km) }}" placeholder="Distance to nearest city (km)" class="rounded-xl border-navy/20">
    </div>
    <fieldset><legend class="mb-1 text-sm font-semibold">Amenities</legend><div class="grid grid-cols-2 gap-1 text-sm sm:grid-cols-3">@foreach (\App\Filament\Resources\Islands\Schemas\IslandForm::AMENITIES as $k => $l)<label class="flex items-center gap-2"><input type="checkbox" name="amenities[]" value="{{ $k }}" @checked(in_array($k, old('amenities', $island->amenities ?? [])))> {{ $l }}</label>@endforeach</div></fieldset>
    <p class="rounded-xl bg-gold/10 p-3 text-sm">Be accurate about ownership. A tax declaration is not a title: say so plainly, because buyers are shown a warning either way.</p>
</x-wizard>
