<x-app-layout description="Stories from private islands and the people who bought, sold or stayed on them." :title="$story ? $story->getTranslation('title', 'en') : 'Owner stories'">
    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
        @if ($story)<p class="text-sm"><a class="underline" href="{{ route('stories.index') }}">{{ __('All stories') }}</a></p><h1 class="mt-3 text-3xl sm:text-4xl">{{ $story->getTranslation('title', 'en') }}</h1>@include('blocks.render', ['blocks' => $story->blocks ?? []])
        @else<h1 class="text-3xl sm:text-4xl">{{ __('Owner stories') }}</h1>
            <div class="mt-6 space-y-4">@forelse ($stories as $s)<a class="card block p-6" href="{{ route('stories.show', $s->slug) }}"><h2 class="text-xl">{{ $s->getTranslation('title', 'en') }}</h2></a>@empty<p class="text-navy/70">{{ __('No stories yet. They appear here only when an owner tells one and agrees to share it.') }}</p>@endforelse</div>@endif
    </div>
</x-app-layout>
