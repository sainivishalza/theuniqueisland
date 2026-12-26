<x-app-layout :title="$guide->meta_title ?: $guide->title" :description="$guide->meta_description" :schema="['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')], ['@type' => 'ListItem', 'position' => 2, 'name' => 'Guides', 'item' => route('guides.index')], ['@type' => 'ListItem', 'position' => 3, 'name' => $guide->getTranslation('title', 'en')]]]">
    <article class="mx-auto max-w-3xl px-4 py-10">
        <nav aria-label="Breadcrumb" class="text-xs text-navy/70 -my-3 [&_a]:inline-block [&_a]:py-3.5"><a href="{{ route('home') }}">{{ __('Home') }}</a> / <a href="{{ route('guides.index') }}">{{ __('Guides') }}</a></nav>
        <h1 class="mt-3 text-4xl font-bold">{{ $guide->title }}</h1><div class="gold-rule mt-3"></div>
        @php
            $headings = collect($guide->blocks ?? [])->where('type', 'heading')->pluck('data.text')->filter()->values();
            $words = collect($guide->blocks ?? [])->where('type', 'text')->sum(fn ($b) => str_word_count(strip_tags((string) ($b['data']['text'] ?? ''))));
        @endphp
        <p class="mt-3 text-sm text-navy/70">{{ __(':n min read', ['n' => max(1, (int) ceil($words / 200))]) }}</p>
        @if ($headings->count() >= 3)
            <nav aria-label="{{ __('On this page') }}" class="mt-6 rounded-2xl bg-sand p-5 text-sm"><p class="font-semibold">{{ __('On this page') }}</p>
                <ol class="mt-2 list-decimal space-y-1 ps-5">@foreach ($headings as $h)<li><a class="inline-block py-1 underline decoration-gold" href="#{{ \Illuminate\Support\Str::slug($h) }}">{{ $h }}</a></li>@endforeach</ol></nav>
        @endif
        <div class="mt-8 space-y-4 leading-relaxed">
            @include('blocks.render', ['blocks' => $guide->blocks])
        </div>
        <p class="mt-10 rounded-xl bg-sand p-4 text-sm">{{ __('General information only, not legal advice. Laws change: confirm everything with an independent local lawyer before paying anything.') }}</p>
        <p class="mt-6 flex flex-wrap gap-3 text-sm" data-guide-links>@foreach ($countries ?? [] as $c)<a class="btn-ghost" href="{{ route('countries.show', strtolower($c->code)) }}">{{ __('Private islands in :country', ['country' => $c->name]) }}</a>@endforeach<a class="btn-ghost" href="{{ route('island-prices') }}">{{ __('What does a private island cost?') }}</a></p>
    </article>
    @if (isset($related) && $related->isNotEmpty())
        <section class="mx-auto max-w-5xl px-4 pb-16" aria-label="{{ __('Related guides') }}"><h2 class="text-2xl">{{ __('Related guides') }}</h2>
            <div class="mt-6 grid gap-6 md:grid-cols-3">@foreach ($related as $g)<a href="{{ route('guides.show', $g->slug) }}" class="card flex flex-col p-6"><p class="eyebrow">{{ __('Guide') }}</p><h3 class="mt-2 text-lg font-semibold">{{ $g->getTranslation('title', 'en') }}</h3><span class="card-more mt-auto pt-4">{{ __('Read the guide') }}</span></a>@endforeach</div></section>
    @endif
</x-app-layout>
