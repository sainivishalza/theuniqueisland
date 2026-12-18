@php
    $groups = [
        'Title and ownership' => ['Get a copy of the title or lease and the seller\'s proof of identity', 'Have an independent local lawyer search the land registry', 'Confirm whether a foreigner may own this, or only lease it', 'Check for mortgages, claims, disputes and unpaid taxes', 'Check lease length, renewal terms and who owns buildings'],
        'Land, access and permits' => ['Confirm the boundaries with a licensed surveyor', 'Confirm legal access by water, road or air, including easements', 'Ask what may be built and which permits are needed', 'Check protected area, reef, mangrove and foreshore rules', 'Check storm, flood and erosion history with local people'],
        'Running it' => ['Fresh water source and how it is tested', 'Power, fuel supply and internet', 'Nearest hospital, airport and boat landing', 'Staff, security and local community expectations', 'Yearly costs: tax, insurance, maintenance, transport'],
        'Money and signing' => ['Never pay a deposit before the title is verified', 'Confirm the bank account by phone with your lawyer, not by email', 'Use a written agreement reviewed by your own lawyer', 'Visit the island, or send someone you trust'],
    ];
    $total = collect($groups)->flatten()->count();
    $key = 'checklist-'.($island?->slug ?? 'general');
@endphp
<x-app-layout title="Buyer due-diligence checklist" description="What to check before you pay for a private island.">
    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6" x-data="{ done: JSON.parse(localStorage.getItem('{{ $key }}') || '[]'), save() { localStorage.setItem('{{ $key }}', JSON.stringify(this.done)) } }">
        <h1 class="text-3xl sm:text-4xl">Buyer due-diligence checklist</h1>
        @if ($island)<p class="mt-2">For <a class="underline" href="{{ route('islands.show', $island->slug) }}">{{ $island->getTranslation('title', 'en') }}</a></p>@endif
        <p class="mt-2 text-sm text-navy/70">General guidance, not legal advice. Rules differ by country. Your ticks stay in this browser only.</p>
        <p class="mt-4 text-sm font-semibold" role="status"><span x-text="done.length">0</span> of {{ $total }} done</p>
        <div class="mt-2 h-2 rounded-full bg-navy/10"><div class="h-2 rounded-full bg-teal-ink" :style="`width: ${Math.round(done.length / {{ $total }} * 100)}%`"></div></div>
        @foreach ($groups as $heading => $items)
            <fieldset class="mt-8"><legend class="font-display text-xl font-semibold">{{ $heading }}</legend>
                @foreach ($items as $item)<label class="flex min-h-11 items-center gap-3 border-b border-navy/10 py-2 text-sm"><input type="checkbox" value="{{ $loop->parent->index }}-{{ $loop->index }}" x-model="done" @change="save()" class="h-5 w-5 shrink-0"><span>{{ $item }}</span></label>@endforeach
            </fieldset>
        @endforeach
        <div class="no-print mt-8 flex flex-wrap gap-3">
            <button type="button" class="btn-primary" onclick="window.print()">Print or save as PDF</button>
            <button type="button" class="btn-ghost" @click="done = []; save()">Clear ticks</button>
        </div>
    </div>
</x-app-layout>
