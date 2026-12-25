<x-app-layout title="{{ __('Directory') }}" description="Lawyers, surveyors, builders, solar and water partners, and services for island buyers.">
    <div class="mx-auto max-w-4xl px-4 py-10 sm:px-6"><h1 class="text-3xl sm:text-4xl">{{ __('Directory') }}</h1>
        <p class="mt-2 text-sm text-navy/70">{{ __('These people agreed to be listed. We do not employ them or guarantee their work: check their licence yourself.') }} {{ __('Some partners pay us a referral commission when you hire them; you never pay us anything.') }}</p>
        @foreach ($groups as $kind => $list)<h2 class="mt-8 text-2xl">{{ \App\Models\Provider::KINDS[$kind] ?? $kind }}</h2>
            <ul class="mt-3 grid gap-4 sm:grid-cols-2">@foreach ($list as $p)<li class="card p-5 text-sm"><p class="font-display text-lg font-semibold">{{ $p->name }}</p>
                <p class="text-navy/70">{{ implode(' · ', array_filter([$p->role, $countries[$p->country_code] ?? null, $p->languages])) }}</p>
                <p class="mt-2 break-words">{{ $p->contact }}</p>@if ($p->fee_note)<p class="mt-1 text-xs text-navy/70">{{ $p->fee_note }}</p>@endif</li>@endforeach</ul>@endforeach
    </div>
</x-app-layout>
