<x-app-layout title="Plans for island owners" description="List your private island on The Unique Island: free and paid plans for hosts.">
    <div class="mx-auto max-w-5xl px-4 py-10"><h1 class="text-4xl font-bold">Plans for island owners</h1><div class="gold-rule mt-3"></div>
        <p class="mt-4 text-sm">Every island is reviewed before it goes live. We never take payment for a sale or rental: plans only pay for listing space and visibility.</p>
        <div class="mt-8 grid gap-4 md:grid-cols-3">@foreach ($plans as $p)
            <article class="card p-5"><h2 class="text-xl font-semibold">{{ $p->name }}</h2><p class="font-display text-2xl font-bold">{{ $p->isFree() ? 'Free' : $p->currency.' '.number_format((float) $p->price, 2) }}@if ($p->period_days && ! $p->isFree())<span class="text-sm font-normal"> / {{ $p->period_days }} days</span>@endif</p>
                <ul class="mt-2 list-disc pl-5 text-sm"><li>{{ $p->max_islands === null ? 'Unlimited islands' : 'Up to '.$p->max_islands.' islands' }}</li>@if ($p->featured)<li>Shown first, with a Featured badge</li>@endif</ul>
                @if ($p->description)<p class="mt-2 text-sm text-navy/70">{{ $p->description }}</p>@endif</article>@endforeach</div>
        <p class="mt-8"><a class="btn-primary" href="{{ route('host.become') }}">Become a host</a></p></div>
</x-app-layout>
