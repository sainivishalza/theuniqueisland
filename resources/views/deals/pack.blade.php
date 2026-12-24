<x-panel title="Deal pack">
    <div class="panel-page max-w-3xl">
        <div class="panel-hero"><p class="text-xs uppercase tracking-[0.25em] text-gold">Deal pack for the partner firm</p><h1>{{ $deal->island?->getTranslation('title', 'en') ?? 'Island deal' }} · deal #{{ $deal->id }}</h1></div>
        <p class="mt-4 text-sm text-navy/70">For {{ $deal->provider?->name ?? 'the partner firm' }}. Facts below are as the listing and the buyer gave them; nothing here was checked by The Unique Island, and none of it is legal advice.</p>
        <section class="mt-6 card p-4">
            <h2 class="font-semibold">What the buyer shared</h2>
            <ul class="mt-2 text-sm space-y-1">
                <li>Citizenship: {{ $deal->buyer_citizenship ?: 'not shared' }}</li>
                <li>Buying: {{ \App\Models\Deal::BUYING_AS[$deal->buying_as] ?? 'not shared' }}</li>
                <li>Timeline: {{ \App\Models\Deal::TIMELINES[$deal->buyer_timeline] ?? 'not shared' }}</li>
                <li>Stage: {{ \App\Models\Deal::STAGES[$deal->stage] ?? $deal->stage }}</li>
                @if ($deal->viewing_requested_at)<li>Viewing asked for: {{ implode(', ', $deal->viewing_options ?? []) }} ({{ \App\Actions\Deals\RequestViewing::MODES[$deal->viewing_mode] ?? $deal->viewing_mode }})</li>@endif
            </ul>
        </section>
        <section class="mt-4 card p-4">
            <h2 class="font-semibold">Buyer's checklist</h2>
            <ul class="mt-2 text-sm space-y-1">@foreach (\App\Models\Deal::CHECKLIST as $key => $label)
                <li>{{ ($deal->checklist[$key] ?? false) ? 'Done' : 'Not yet' }}: {{ $label }}</li>
            @endforeach</ul>
        </section>
        <section class="mt-4 card p-4">
            <h2 class="font-semibold">Files shared in the deal chat</h2>
            <ul class="mt-2 text-sm space-y-1">@forelse ($files as $file)
                <li><a class="underline" href="{{ route('deals.file', [$deal, $file]) }}">{{ $file->attachment_name }}</a> · {{ \App\Models\DealMessage::ROLES[$file->role] ?? $file->role }} · {{ $file->created_at->toFormattedDateString() }}</li>
            @empty<li>None yet.</li>@endforelse</ul>
        </section>
        <section class="mt-4 card p-4">
            <h2 class="font-semibold">The listing</h2>
            <p class="mt-2 whitespace-pre-line text-sm">{{ $facts }}</p>
        </section>
        @if ($guide)<p class="mt-4 text-sm">The country guide on our site was checked by {{ $guide->checkedBy?->name }} on {{ $guide->checked_on?->toFormattedDateString() }}.</p>@endif
        <p class="mt-6"><a class="underline" href="{{ route('deals.show', $deal) }}">Back to the deal chat</a></p>
    </div>
</x-panel>
