<x-app-layout title="Hosts" description="Verified island owners and dealers.">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6"><h1 class="text-4xl font-bold">Hosts</h1><div class="gold-rule mt-3"></div>
        <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">@foreach ($hosts as $h)
            <a href="{{ route('hosts.show', $h) }}" class="card p-6"><h2 class="text-xl font-semibold">{{ $h->display_name }}</h2>@if ($h->verified_at)<x-badge class="mt-2 !bg-teal-ink !text-white">Verified</x-badge>@endif
                <p class="mt-2 line-clamp-3 text-sm text-navy/70">{{ $h->bio }}</p><p class="mt-3 text-sm font-semibold">{{ $h->islands_count }} islands</p></a>@endforeach</div>
        <div class="mt-8">{{ $hosts->links() }}</div></div>
</x-app-layout>
