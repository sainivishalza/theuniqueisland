<x-app-layout title="News" description="News and announcements from The Unique Island.">
    <div class="mx-auto max-w-3xl px-4 py-10"><h1 class="text-4xl font-bold">News</h1><div class="gold-rule mt-3"></div>
        <div class="mt-8 space-y-4">@forelse ($posts as $p)
            <a href="{{ route('news.show', $p->slug) }}" class="card block p-6"><p class="text-xs text-navy/70">{{ $p->created_at->format('j F Y') }}</p><h2 class="mt-1 text-2xl font-semibold">{{ $p->getTranslation('title', 'en') }}</h2><p class="mt-2 text-sm text-navy/70">{{ $p->meta_description }}</p></a>
        @empty<p class="text-navy/70">Nothing here yet.</p>@endforelse</div>
        <div class="mt-6">{{ $posts->links() }}</div></div>
</x-app-layout>
