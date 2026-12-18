<x-panel title="Your account">
    <div class="panel-page max-w-6xl">
        <div class="panel-hero"><p class="text-xs uppercase tracking-[0.25em] text-gold">My account</p><h1>Welcome back, {{ \Illuminate\Support\Str::before(auth()->user()->name.' ', ' ') }}</h1><p>Your saved islands, searches and conversations in one place.</p>
            <div class="mt-4 flex flex-wrap gap-3"><a href="{{ route('islands.index') }}" class="btn-gold">Browse islands</a>@if (auth()->user()->host?->status === 'approved')<a href="{{ route('host.dashboard') }}" class="btn-ghost !border-white/60 !text-white">Host dashboard</a>@else<a href="{{ route('host.become') }}" class="btn-ghost !border-white/60 !text-white">List your island</a>@endif</div></div>
        @if (session('status'))<p class="mt-4 alert alert-success">{{ session('status') }}</p>@endif
        <div class="mt-6 grid gap-4 sm:grid-cols-3">
            @foreach ([['Favourites', $favourites, route('favourites.index'), 'Islands you saved'], ['Saved searches', $searches, route('searches.index'), 'Email alerts'], ['My enquiries', $enquiries, route('account.enquiries'), 'Sent to hosts']] as [$label, $n, $url, $hint])
                <a href="{{ $url }}" class="panel-stat"><span class="panel-stat-n">{{ $n }}</span><span class="font-semibold">{{ $label }}</span><span class="text-xs text-navy/70">{{ $hint }} →</span></a>@endforeach
        </div>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <a href="{{ route('account.profile') }}" class="panel-stat"><span class="font-semibold">Profile and privacy</span><span class="text-xs text-navy/70">Name, currency, your data →</span></a>
            <a href="{{ route('security.show') }}" class="panel-stat"><span class="font-semibold">Security</span><span class="text-xs text-navy/70">Password and two-factor →</span></a>
        </div>
        @if ($recommended->isNotEmpty())
            <section class="mt-10" aria-label="Recommended islands"><h2 class="text-2xl font-semibold">Islands you might like</h2><p class="text-sm text-navy/70">Based on the islands you saved. Nothing else about you is tracked.</p>
                <div class="mt-4 grid gap-6 sm:grid-cols-2">@foreach ($recommended as $island)<x-island-card :island="$island" :level="2" />@endforeach</div></section>
        @endif
        @unless (auth()->user()->host)<p class="mt-8 text-sm">Own an island? <a class="underline" href="{{ route('host.become') }}">Become a host</a>.</p>@endunless
    </div>
</x-panel>
