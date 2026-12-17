<x-app-layout :title="$guide->meta_title ?: $guide->getTranslation('title', 'en')" :description="$guide->meta_description">
    <article class="mx-auto max-w-3xl px-4 py-10">
        <nav aria-label="Breadcrumb" class="text-xs text-navy/70"><a href="{{ route('home') }}">Home</a> / <a href="{{ route('guides.index') }}">Guides</a></nav>
        <h1 class="mt-3 text-4xl font-bold">{{ $guide->getTranslation('title', 'en') }}</h1><div class="gold-rule mt-3"></div>
        <div class="mt-8 space-y-4 leading-relaxed">
            @include('blocks.render', ['blocks' => $guide->blocks])
        </div>
        <p class="mt-10 rounded-xl bg-sand p-4 text-sm">General information only, not legal advice. Laws change: confirm everything with an independent local lawyer before paying anything.</p>
    </article>
</x-app-layout>
