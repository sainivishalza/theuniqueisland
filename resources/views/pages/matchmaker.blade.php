@php $cur = \App\Support\Currency::current(); @endphp
<x-app-layout title="Find my island" description="Answer a few questions and see which listed islands fit.">
    <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6">
        <h1 class="text-3xl sm:text-4xl">{{ __('Find my island') }}</h1>
        <p class="mt-2 text-navy/70">{{ __('Answer what matters to you. We compare it with what each listing says, and show what fits and what does not.') }}</p>
        <form method="GET" action="{{ route('matchmaker') }}" class="mt-6 grid gap-4 sm:grid-cols-2" hx-boost="false">
            <label class="text-sm font-semibold">{{ __('I want to') }}<select name="listing" class="field mt-1 min-h-11"><option value="sale">{{ __('Buy') }}</option><option value="rent" @selected(($wishes['listing'] ?? '') === 'rent')>{{ __('Rent') }}</option></select></label>
            <label class="text-sm font-semibold">{{ __('Budget (per night if renting)') }} ({{ $cur }})<input name="budget" type="number" min="0" step="any" value="{{ $wishes['budget'] ?? '' }}" class="field mt-1 min-h-11"></label>
            <label class="text-sm font-semibold">{{ __('Smallest size (hectares)') }}<input name="min_area" type="number" min="0" step="any" value="{{ $wishes['min_area'] ?? '' }}" class="field mt-1 min-h-11"></label>
            <label class="text-sm font-semibold">{{ __('Airport within (km)') }}<input name="airport_km" type="number" min="0" step="any" value="{{ $wishes['airport_km'] ?? '' }}" class="field mt-1 min-h-11"></label>
            <label class="text-sm font-semibold">{{ __('Kind of island') }}<select name="island_type" class="field mt-1 min-h-11"><option value="">{{ __('Any') }}</option>@foreach (array_keys(\App\Support\IslandVocab::keys('ISLAND_TYPES')) as $t)<option value="{{ $t }}" @selected(($wishes['island_type'] ?? '') === $t)>{{ ucfirst($t) }}</option>@endforeach</select></label>
            <label class="flex min-h-11 items-center gap-3 self-end text-sm"><input type="checkbox" name="freehold" value="1" @checked($wishes['freehold'] ?? false) class="h-5 w-5"> {{ __('I want freehold or Torrens title') }}</label>
            <fieldset class="sm:col-span-2"><legend class="text-sm font-semibold">{{ __('Must have') }}</legend><div class="mt-1 flex flex-wrap gap-x-5">@foreach (\App\Support\IslandVocab::AMENITIES as $k => $label)<label class="flex min-h-11 items-center gap-2 text-sm"><input type="checkbox" name="amenities[]" value="{{ $k }}" @checked(in_array($k, $wishes['amenities'] ?? [], true)) class="h-5 w-5">{{ $label }}</label>@endforeach</div></fieldset>
            <button class="btn-primary justify-self-start">{{ __('Show my matches') }}</button>
        </form>
        @if ($results !== null)
            <h2 class="mt-10 text-2xl">{{ $results->isEmpty() ? __('No listed islands yet for this choice') : __('Closest matches') }}</h2>
            <div class="mt-4 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">@foreach ($results as $r)<div><x-island-card :island="$r['island']" :level="3" />
                <p class="mt-2 text-sm font-semibold">{{ $r['score'] }}% {{ __('of your wishes') }} · <a class="underline" href="{{ route('islands.show', $r['island']->slug) }}?{{ http_build_query($wishes) }}">{{ __('See how it fits') }}</a></p>
                @if ($r['met'])<p class="text-xs text-success">{{ __('Fits:') }} {{ implode(', ', $r['met']) }}</p>@endif
                @if ($r['missed'])<p class="text-xs text-navy/70">{{ __('Does not fit or not stated:') }} {{ implode(', ', $r['missed']) }}</p>@endif</div>@endforeach</div>
            <x-email-islands :slugs="$results->map(fn ($r) => $r['island']->slug)->all()" class="mt-8" />
            <div class="mt-10 rounded-2xl bg-sand p-6"><h2 class="text-xl">{{ __('Not quite right?') }}</h2>
                <p class="mt-2 text-navy/70">{{ __('Tell island brokers what you are looking for. They can write to you, and we never show your name or email.') }}</p>
                <x-button :href="route('wanted', array_filter(['listing_type' => $wishes['listing'] ?? null, 'budget' => $wishes['budget'] ?? null, 'currency' => $cur, 'min_area_ha' => $wishes['min_area'] ?? null]))" class="mt-4">{{ __('Post what I am looking for') }}</x-button></div>
        @endif
    </div>
</x-app-layout>
