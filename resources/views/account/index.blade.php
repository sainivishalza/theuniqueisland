<x-app-layout title="Your account">
    <div class="mx-auto max-w-4xl px-4 py-10"><h1 class="text-4xl font-bold">Your account</h1><div class="gold-rule mt-3"></div>
        @if (session('status'))<p class="mt-4 alert alert-success">{{ session('status') }}</p>@endif
        <div class="mt-8 grid gap-4 sm:grid-cols-2">
            @foreach ([['Favourites', $favourites, route('favourites.index')], ['Saved searches', $searches, route('searches.index')], ['My enquiries', $enquiries, route('account.enquiries')], ['Profile and privacy', null, route('account.profile')]] as [$label, $n, $url])
                <a href="{{ $url }}" class="card p-6"><p class="text-xl font-semibold">{{ $label }}</p>@if ($n !== null)<p class="font-display text-3xl text-teal-ink">{{ $n }}</p>@endif</a>@endforeach
        </div>
        @if ($recommended->isNotEmpty())
            <section class="mt-10" aria-label="Recommended islands"><h2 class="text-2xl font-semibold">Islands you might like</h2><p class="text-sm text-navy/70">Based on the islands you saved. Nothing else about you is tracked.</p>
                <div class="mt-4 grid gap-6 sm:grid-cols-2">@foreach ($recommended as $island)<x-island-card :island="$island" :level="2" />@endforeach</div></section>
        @endif
        @unless (auth()->user()->host)<p class="mt-8 text-sm">Own an island? <a class="underline" href="{{ route('host.become') }}">Become a host</a>.</p>@endunless
    </div>
</x-app-layout>
