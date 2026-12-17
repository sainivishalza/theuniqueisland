@php($countries = \App\Models\Country::withCount(['islands' => fn ($q) => $q->live()])->whereHas('islands', fn ($q) => $q->live())->orderByDesc('islands_count')->take(8)->get())
@if ($countries->isNotEmpty())
    <section class="bg-sand py-14"><div class="mx-auto max-w-7xl px-4 sm:px-6"><h2 class="text-3xl font-bold">{{ $d['title'] ?? 'Destinations' }}</h2><div class="gold-rule mt-3"></div>
        <div class="mt-8 grid grid-cols-2 gap-4 md:grid-cols-4">@foreach ($countries as $c)<a href="{{ route('islands.index', ['country' => $c->code]) }}" class="card p-6 text-center"><span class="text-4xl">{{ $c->flag }}</span><p class="mt-2 font-semibold">{{ $c->name }}</p><p class="text-xs text-navy/70">{{ $c->islands_count }} islands</p></a>@endforeach</div></div></section>
@endif
