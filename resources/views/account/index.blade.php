<x-app-layout title="Your account">
    <div class="mx-auto max-w-4xl px-4 py-10"><h1 class="text-4xl font-bold">Your account</h1><div class="gold-rule mt-3"></div>
        @if (session('status'))<p class="mt-4 rounded-xl bg-teal/10 p-3 text-sm text-teal-ink">{{ session('status') }}</p>@endif
        <div class="mt-8 grid gap-4 sm:grid-cols-2">
            @foreach ([['Favourites', $favourites, route('favourites.index')], ['Saved searches', $searches, route('searches.index')], ['My enquiries', $enquiries, route('account.enquiries')], ['Profile and privacy', null, route('account.profile')]] as [$label, $n, $url])
                <a href="{{ $url }}" class="card p-6"><p class="text-xl font-semibold">{{ $label }}</p>@if ($n !== null)<p class="font-display text-3xl text-teal-ink">{{ $n }}</p>@endif</a>@endforeach
        </div>
        @unless (auth()->user()->host)<p class="mt-8 text-sm">Own an island? <a class="underline" href="{{ route('host.become') }}">Become a host</a>.</p>@endunless
    </div>
</x-app-layout>
