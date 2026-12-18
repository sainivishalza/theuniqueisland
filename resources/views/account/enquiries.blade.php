<x-panel :title="__('My enquiries')">
    <div class="panel-page max-w-4xl"><h1 class="text-4xl font-bold">{{ __('My enquiries') }}</h1><div class="gold-rule mt-3"></div>
        <div class="mt-8 space-y-3">@forelse ($enquiries as $e)
            <article class="card p-5"><div class="flex flex-wrap justify-between gap-2"><a class="font-semibold underline decoration-gold" href="{{ route('islands.show', $e->island->slug) }}">{{ $e->island->getTranslation('title', 'en') }}</a><x-badge>{{ ucfirst($e->status) }}</x-badge></div>
                <p class="mt-1 text-xs text-navy/70">{{ ucfirst($e->type) }} · {{ $e->created_at->toFormattedDateString() }}</p><p class="mt-2 text-sm">{{ $e->message }}</p>
                @if ($e->status === 'completed' && ! in_array($e->island_id, $reviewed))<a class="mt-2 inline-block text-sm underline" href="{{ route('islands.show', $e->island->slug) }}#reviews">{{ __('Leave a review') }}</a>@endif</article>
        @empty<p>{{ __('No enquiries yet.') }}</p>@endforelse</div><div class="mt-6">{{ $enquiries->links() }}</div></div>
</x-panel>
