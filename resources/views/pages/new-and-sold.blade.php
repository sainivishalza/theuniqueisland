<x-app-layout description="Private islands newly listed and recently sold, month by month." :title="__('New and sold islands, :month', ['month' => $from->translatedFormat('F Y')])">
    <div class="mx-auto max-w-6xl px-4 py-12">
        <h1 class="text-3xl font-bold">{{ __('New and sold islands, :month', ['month' => $from->translatedFormat('F Y')]) }}</h1>
        <p class="mt-3 flex flex-wrap gap-6 text-sm">
            <a class="inline-flex min-h-11 items-center underline" href="{{ route('new-and-sold', $from->copy()->subMonth()->format('Y-m')) }}">{{ __('Previous month') }}</a>
            @if ($from->copy()->addMonth()->isPast())<a class="inline-flex min-h-11 items-center underline" href="{{ route('new-and-sold', $from->copy()->addMonth()->format('Y-m')) }}">{{ __('Next month') }}</a>@endif
        </p>
        @foreach ([__('Newly listed') => $new, __('Sold') => $sold] as $heading => $islands)
            <section class="mt-10"><h2 class="text-2xl font-semibold">{{ $heading }} ({{ $islands->count() }})</h2><div class="gold-rule my-3"></div>
                <ul class="divide-y divide-navy/10">@forelse ($islands as $island)
                    <li class="flex flex-wrap justify-between gap-2 py-3">@if ($island->status === 'live')<a class="underline" href="{{ route('islands.show', $island->slug) }}">{{ $island->title }}</a>@else<span>{{ $island->title }}</span>@endif<span class="text-sm text-navy/70">{{ $island->country?->name }}</span></li>
                @empty<li class="py-3 text-sm text-navy/70">{{ __('None this month.') }}</li>@endforelse</ul></section>
        @endforeach
    </div>
</x-app-layout>
