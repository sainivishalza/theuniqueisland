@php
    $groups = [
        __('Title and ownership') => [__('Get a copy of the title or lease and the seller\'s proof of identity'), __('Have an independent local lawyer search the land registry'), __('Confirm whether a foreigner may own this, or only lease it'), __('Check for mortgages, claims, disputes and unpaid taxes'), __('Check lease length, renewal terms and who owns buildings')],
        __('Land, access and permits') => [__('Confirm the boundaries with a licensed surveyor'), __('Confirm legal access by water, road or air, including easements'), __('Ask what may be built and which permits are needed'), __('Check protected area, reef, mangrove and foreshore rules'), __('Check storm, flood and erosion history with local people')],
        __('Running it') => [__('Fresh water source and how it is tested'), __('Power, fuel supply and internet'), __('Nearest hospital, airport and boat landing'), __('Staff, security and local community expectations'), __('Yearly costs: tax, insurance, maintenance, transport')],
        __('Money and signing') => [__('Never pay a deposit before the title is verified'), __('Confirm the bank account by phone with your lawyer, not by email'), __('Use a written agreement reviewed by your own lawyer'), __('Visit the island, or send someone you trust')],
    ];
    $total = collect($groups)->flatten()->count();
    $key = 'checklist-'.($island?->slug ?? 'general');
@endphp
<x-app-layout title="Buyer due-diligence checklist" description="What to check before you pay for a private island.">
    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6" x-data="{ done: JSON.parse(localStorage.getItem('{{ $key }}') || '[]'), save() { localStorage.setItem('{{ $key }}', JSON.stringify(this.done)) } }">
        <h1 class="text-3xl sm:text-4xl">{{ __('Buyer due-diligence checklist') }}</h1>
        @if ($island)<p class="mt-2">{{ __('For') }} <a class="underline" href="{{ route('islands.show', $island->slug) }}">{{ $island->getTranslation('title', 'en') }}</a></p>@endif
        <p class="mt-2 text-sm text-navy/70">{{ __('General guidance, not legal advice. Rules differ by country. Your ticks stay in this browser only.') }}</p>
        @if ($guide)<p class="mt-3 rounded-xl bg-sand p-3 text-sm"><a class="font-semibold underline" href="{{ route('buying-guides.show', strtolower($guide->country_code)) }}">{{ __('Buying guide for :country, checked by a local firm', ['country' => $guide->country?->name ?? $guide->country_code]) }}</a></p>
        @elseif (! $island && $guides->isNotEmpty())<p class="mt-3 text-sm">{{ __('Country buying guides:') }} @foreach ($guides as $g)<a class="underline" href="{{ route('buying-guides.show', strtolower($g->country_code)) }}">{{ $g->country?->name ?? $g->country_code }}</a>@if (! $loop->last), @endif @endforeach</p>@endif
        <p class="mt-3 text-sm"><a class="underline" href="{{ route('guides.show', 'how-to-pay-safely') }}">{{ __('How to pay safely for an island') }}</a></p>
        <p class="mt-4 text-sm font-semibold" role="status"><span x-text="done.length">0</span> {{ __('of') }} {{ $total }} {{ __('done') }}</p>
        <div class="mt-2 h-2 rounded-full bg-navy/10"><div class="h-2 rounded-full bg-teal-ink" :style="`width: ${Math.round(done.length / {{ $total }} * 100)}%`"></div></div>
        @foreach ($groups as $heading => $items)
            <fieldset class="mt-8"><legend class="font-display text-xl font-semibold">{{ $heading }}</legend>
                @foreach ($items as $item)<label class="flex min-h-11 items-center gap-3 border-b border-navy/10 py-2 text-sm"><input type="checkbox" value="{{ $loop->parent->index }}-{{ $loop->index }}" x-model="done" @change="save()" class="h-5 w-5 shrink-0"><span>{{ $item }}</span></label>@endforeach
            </fieldset>
        @endforeach
        <div class="no-print mt-8 flex flex-wrap gap-3">
            <button type="button" class="btn-primary" onclick="window.print()">{{ __('Print or save as PDF') }}</button>
            <button type="button" class="btn-ghost" @click="done = []; save()">{{ __('Clear ticks') }}</button>
        </div>
    </div>
    <p class="mx-auto max-w-3xl px-4 pb-10"><a class="inline-flex min-h-11 items-center underline" href="{{ route('rules.compare') }}">{{ __('Compare buying rules') }}</a></p>
</x-app-layout>
