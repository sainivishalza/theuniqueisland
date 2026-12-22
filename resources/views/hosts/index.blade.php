<x-app-layout title="{{ __('Hosts') }}" description="Verified island owners and dealers.">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6"><h1 class="text-4xl font-bold">{{ __('Hosts') }}</h1><div class="gold-rule mt-3"></div>
        <nav class="mt-6 flex flex-wrap gap-2" aria-label="{{ __('Sort by') }}">@foreach (['islands' => __('Most islands'), 'verified' => __('Verified first'), 'name' => __('A to Z')] as $k => $l)<a href="{{ route('hosts.index', ['sort' => $k]) }}" @if ($sort === $k) aria-current="true" @endif class="inline-flex min-h-11 items-center rounded-full px-4 text-sm font-semibold transition-colors {{ $sort === $k ? 'bg-navy text-white' : 'bg-sand text-navy hover:bg-navy/10' }}">{{ $l }}</a>@endforeach</nav>
        @if ($hosts->isEmpty())<div class="mt-8 rounded-2xl bg-sand p-10 text-center"><p class="font-display text-2xl">{{ __('No hosts to show yet.') }}</p><a class="btn-primary mt-4" href="{{ route('islands.index') }}">{{ __('Browse islands') }}</a></div>@endif
        <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">@foreach ($hosts as $h)
            <a href="{{ route('hosts.show', $h) }}" class="card flex flex-col p-6"><div class="flex items-center gap-3"><span class="flex h-12 w-12 flex-none items-center justify-center rounded-full bg-navy font-display text-lg font-semibold text-white" aria-hidden="true">{{ mb_strtoupper(mb_substr($h->display_name, 0, 1)) }}</span>
                <div class="min-w-0"><h2 class="truncate text-xl font-semibold">{{ $h->display_name }}</h2>@if ($h->verified_at)<x-badge class="mt-1 !bg-teal-ink !text-white">{{ __('Verified') }}</x-badge>@endif</div></div>
                <p class="mt-3 line-clamp-3 text-sm text-navy/70">{{ $h->bio }}</p><p class="mt-auto pt-4 text-sm font-semibold">{{ $h->islands_count }} {{ __('islands') }}</p></a>@endforeach</div>
        <div class="mt-8">{{ $hosts->links() }}</div></div>
</x-app-layout>
