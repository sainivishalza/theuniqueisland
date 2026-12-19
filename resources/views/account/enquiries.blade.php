<x-panel :title="__('My enquiries')">
    <div class="panel-page max-w-4xl"><h1 class="text-4xl font-bold">{{ __('My enquiries') }}</h1><div class="gold-rule mt-3"></div>
        <div class="mt-8 space-y-3">@forelse ($enquiries as $e)
            <article class="card p-5"><div class="flex flex-wrap justify-between gap-2"><a class="font-semibold underline decoration-gold" href="{{ route('islands.show', $e->island->slug) }}">{{ $e->island->getTranslation('title', 'en') }}</a><x-badge>{{ ucfirst($e->status) }}</x-badge></div>
                <p class="mt-1 text-xs text-navy/70">{{ ucfirst($e->type) }} · {{ $e->created_at->toFormattedDateString() }}</p><p class="mt-2 text-sm">{{ $e->message }}</p>
                @php
                    $stage = $e->deal?->stage;
                    $done = ['Sent' => true, 'Host replied' => $e->replies->isNotEmpty(), 'Viewing' => in_array($stage, ['viewing', 'offer', 'contract', 'closed'], true), 'Offer' => in_array($stage, ['offer', 'contract', 'closed'], true), 'Contract' => in_array($stage, ['contract', 'closed'], true), 'Completed' => $stage === 'closed' || $e->status === 'completed'];
                @endphp
                @if ($e->check_in && $e->check_out)<a class="mt-2 inline-flex min-h-11 items-center text-sm underline" href="{{ route('account.trip', $e) }}">{{ __('Trip sheet') }}</a>@endif
                <ol class="mt-3 flex flex-wrap gap-2 text-xs" aria-label="Progress">@foreach ($done as $label => $yes)<li class="rounded-full border px-3 py-1 {{ $yes ? 'border-teal-ink bg-teal-ink text-white' : 'border-navy/20 text-navy/60' }}">{{ $label }}@if (! $yes)<span class="sr-only"> {{ __('not yet') }}</span>@endif</li>@endforeach</ol>
                @if ($e->status === 'completed' && ! in_array($e->island_id, $reviewed))<a class="mt-2 inline-block text-sm underline" href="{{ route('islands.show', $e->island->slug) }}#reviews">{{ __('Leave a review') }}</a>@endif</article>
        @empty<p>{{ __('No enquiries yet.') }}</p>@endforelse</div><div class="mt-6">{{ $enquiries->links() }}</div></div>
</x-panel>
