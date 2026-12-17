<x-app-layout title="Guides" description="Practical guides to buying and renting a private island.">
    <div class="mx-auto max-w-5xl px-4 py-10"><h1 class="text-4xl font-bold">Guides</h1><div class="gold-rule mt-3"></div>
        <div class="mt-8 grid gap-6 md:grid-cols-2">@foreach ($guides as $g)
            <a href="{{ route('guides.show', $g->slug) }}" class="card p-6"><h2 class="text-2xl font-semibold">{{ $g->getTranslation('title', 'en') }}</h2><p class="mt-2 text-sm text-navy/70">{{ $g->meta_description }}</p></a>@endforeach</div></div>
</x-app-layout>
