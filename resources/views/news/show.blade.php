<x-app-layout :title="$post->meta_title ?: $post->getTranslation('title', 'en')" :description="$post->meta_description" :schema="['@context' => 'https://schema.org', '@type' => 'NewsArticle', 'headline' => $post->getTranslation('title', 'en'), 'datePublished' => $post->created_at->toIso8601String(), 'dateModified' => $post->updated_at->toIso8601String(), 'publisher' => ['@type' => 'Organization', 'name' => app(\App\Settings\SiteSettings::class)->site_name], 'mainEntityOfPage' => route('news.show', $post->slug)]">
    <article class="mx-auto max-w-3xl px-4 py-10">
        <nav aria-label="Breadcrumb" class="text-xs text-navy/70"><a href="{{ route('home') }}">Home</a> / <a href="{{ route('news.index') }}">News</a></nav>
        <p class="mt-3 text-xs text-navy/70">{{ $post->created_at->format('j F Y') }}</p>
        <h1 class="text-4xl font-bold">{{ $post->getTranslation('title', 'en') }}</h1><div class="gold-rule mt-3"></div>
        <div class="mt-8 space-y-4 leading-relaxed">@include('blocks.render', ['blocks' => $post->blocks])</div>
    </article>
</x-app-layout>
