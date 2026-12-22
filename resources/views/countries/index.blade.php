<x-app-layout title="{{ __('Private islands by country') }}" description="Browse private islands for sale and rent country by country.">
    <div class="mx-auto max-w-6xl px-4 py-10"><h1 class="text-4xl font-bold">{{ __('Islands by country') }}</h1><div class="gold-rule mt-3"></div>
        <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">@foreach ($countries as $c)
            <a href="{{ route('countries.show', strtolower($c->code)) }}" class="card">
                <div class="dest !rounded-none !shadow-none !ring-0 hover:!translate-y-0">@if ($photos[$c->code] ?? null)<img src="{{ $photos[$c->code] }}" alt="" loading="lazy">@endif<span class="dest-text"><span class="dest-name block">{{ $c->name }}</span><span class="dest-count block">{{ $c->live_count }} {{ \Illuminate\Support\Str::plural('island', $c->live_count) }}</span></span></div>
                @if ($from->has($c->code))<p class="px-5 py-4 text-sm font-semibold">{{ __('From :price', ['price' => \App\Support\Currency::current().' '.number_format((float) $from[$c->code])]) }}</p>@endif</a>@endforeach</div></div>
</x-app-layout>
