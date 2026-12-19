<x-app-layout title="{{ __('Private islands by country') }}" description="Browse private islands for sale and rent country by country.">
    <div class="mx-auto max-w-5xl px-4 py-10"><h1 class="text-4xl font-bold">{{ __('Islands by country') }}</h1><div class="gold-rule mt-3"></div>
        <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">@foreach ($countries as $c)
            <a href="{{ route('countries.show', strtolower($c->code)) }}" class="card p-5"><p class="text-xl font-semibold">{{ $c->name }}</p><p class="text-sm text-navy/70">{{ $c->live_count }} {{ \Illuminate\Support\Str::plural('island', $c->live_count) }}</p>@if ($from->has($c->code))<p class="mt-1 text-sm font-semibold">{{ __('From :price', ['price' => \App\Support\Currency::current().' '.number_format($from[$c->code])]) }}</p>@endif</a>@endforeach</div></div>
</x-app-layout>
