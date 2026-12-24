<div class="mt-6 space-y-3">@forelse ($deals as $deal)
    <a href="{{ route('deals.show', $deal) }}" class="card block p-5">
        <span class="flex flex-wrap justify-between gap-2"><span class="font-semibold">{{ $deal->island?->getTranslation('title', 'en') ?? __('Island deal') }}</span><x-badge>{{ __(\App\Models\Deal::STAGES[$deal->stage] ?? $deal->stage) }}</x-badge></span>
        <span class="mt-1 block text-xs text-navy/70">{{ __(':count messages', ['count' => $deal->messages_count]) }} · {{ $deal->updated_at->diffForHumans() }}</span>
    </a>
@empty<div class="card p-10 text-center"><p class="font-display text-2xl">{{ __('No deal chats yet.') }}</p><p class="mx-auto mt-2 max-w-md text-sm text-navy/70">{{ __('A chat opens here once our team starts a deal with you.') }}</p></div>@endforelse</div>
<div class="mt-6">{{ $deals->links() }}</div>
