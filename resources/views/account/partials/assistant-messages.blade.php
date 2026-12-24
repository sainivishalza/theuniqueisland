<div class="space-y-3">@forelse ($chat->messages ?? [] as $m)
    <article class="card p-4 {{ $m['role'] === 'user' ? 'bg-sand' : '' }}">
        <p class="text-xs text-navy/70">{{ match ($m['role']) { 'user' => __('You'), 'team' => __('The Unique Island team'), default => __('Assistant') } }}</p>
        <p class="mt-1 whitespace-pre-line break-words">{{ $m['text'] }}</p>
    </article>
@empty<p class="text-sm text-navy/70">{{ __('Ask anything about an island, buying or renting. For example: what does this island cost, and can foreigners buy it?') }}</p>@endforelse
@if ($chat->handed_off_at)<p class="text-sm text-navy/70">{{ __('Our team has this chat now and will answer here.') }}</p>@endif</div>
