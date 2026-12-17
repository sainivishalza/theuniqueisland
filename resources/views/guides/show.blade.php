<x-app-layout :title="$guide->meta_title ?: $guide->getTranslation('title', 'en')" :description="$guide->meta_description">
    <article class="mx-auto max-w-3xl px-4 py-10">
        <nav aria-label="Breadcrumb" class="text-xs text-navy/60"><a href="{{ route('home') }}">Home</a> / <a href="{{ route('guides.index') }}">Guides</a></nav>
        <h1 class="mt-3 text-4xl font-bold">{{ $guide->getTranslation('title', 'en') }}</h1><div class="gold-rule mt-3"></div>
        <div class="mt-8 space-y-4 leading-relaxed">
            @foreach ($guide->blocks ?? [] as $b)
                @if (($b['type'] ?? '') === 'heading')<h2 class="pt-4 text-2xl font-semibold">{{ $b['text'] }}</h2>
                @elseif (($b['type'] ?? '') === 'list')<ul class="list-disc space-y-1 pl-6">@foreach ($b['items'] as $item)<li>{{ $item }}</li>@endforeach</ul>
                @else<p>{{ $b['text'] ?? '' }}</p>@endif
            @endforeach
        </div>
        <p class="mt-10 rounded-xl bg-sand p-4 text-sm">General information only, not legal advice. Laws change: confirm everything with an independent local lawyer before paying anything.</p>
    </article>
</x-app-layout>
