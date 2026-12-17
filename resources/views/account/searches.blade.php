<x-app-layout title="Saved searches">
    <div class="mx-auto max-w-3xl px-4 py-10"><h1 class="text-4xl font-bold">Saved searches</h1><div class="gold-rule mt-3"></div>
        @if ($searches->isEmpty())<p class="mt-8">No saved searches yet. Use "Save this search" on a listing page.</p>@endif
        <ul class="mt-8 space-y-3">@foreach ($searches as $s)
            <li class="card flex items-center justify-between gap-4 p-5"><div><p class="font-semibold">{{ $s->name }}</p><p class="text-xs text-navy/60">{{ $s->email_alerts ? 'Email alerts on' : 'No alerts' }}</p></div>
                <div class="flex gap-2"><a class="btn-ghost !py-2" href="{{ route(($s->filters['listing'] ?? null) === 'rent' ? 'islands.rent' : (($s->filters['listing'] ?? null) === 'sale' ? 'islands.buy' : 'islands.index'), \Illuminate\Support\Arr::except($s->filters, 'listing')) }}">Run</a>
                    <form method="POST" action="{{ route('searches.destroy', $s->id) }}" hx-boost="false">@csrf @method('DELETE')<button class="btn-ghost !py-2">Delete</button></form></div></li>@endforeach</ul></div>
</x-app-layout>
