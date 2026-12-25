<x-app-layout :title="$package->title" :description="\Illuminate\Support\Str::limit((string) $package->intro, 155)">
    <div class="mx-auto max-w-6xl px-4 py-10"><p class="text-sm"><a class="underline" href="{{ route('packages') }}">{{ __('All packages') }}</a></p><h1 class="mt-2 text-4xl font-bold">{{ $package->title }}</h1><div class="gold-rule mt-3"></div>
        @if ($package->intro)<p class="mt-4 max-w-3xl whitespace-pre-line">{{ $package->intro }}</p>@endif
        @if ($total > 0)<p class="mt-4 font-semibold">{{ __('Asking prices together: about :total', ['total' => \App\Support\Currency::format($total, 'USD')]) }}</p>@endif
        <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">@foreach ($islands as $island)<x-island-card :island="$island" :level="2" />@endforeach</div>
        <p class="mt-8 text-sm text-navy/70">{{ __('Each island is sold by its own owner or broker. Ask about any of them from its page; your lawyer checks each title separately.') }}</p>
    </div>
</x-app-layout>
