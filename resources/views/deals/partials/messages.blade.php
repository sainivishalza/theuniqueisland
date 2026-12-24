<div class="space-y-3">@forelse ($messages as $m)
    <article class="card p-4 {{ $m->user_id === auth()->id() ? 'bg-sand' : '' }}">
        <p class="text-xs text-navy/70">{{ \App\Support\DealRoom::nameFor($m, $deal) }} · {{ __(\App\Models\DealMessage::ROLES[$m->role] ?? $m->role) }} · {{ $m->created_at->diffForHumans() }}</p>
        <p class="mt-1 whitespace-pre-line break-words">{{ $m->body }}</p>
        @if ($m->attachment_path)<p class="mt-1 text-sm"><a class="underline" href="{{ route('deals.file', [$deal, $m]) }}">{{ __('File') }}: {{ $m->attachment_name }}</a></p>@endif
        @if ($m->user_id !== auth()->id() && $m->role !== 'admin')
            <div class="mt-2 flex gap-4 text-xs">
                <form method="POST" action="{{ route('deals.messages.report', [$deal, $m]) }}">@csrf<button class="underline">{{ __('Report') }}</button></form>
                @if ($m->user_id)<form method="POST" action="{{ route('deals.block', [$deal, $m->user_id]) }}">@csrf<button class="underline">{{ __('Block in this deal') }}</button></form>@endif
            </div>
        @endif
    </article>
@empty<p class="text-sm text-navy/70">{{ __('No messages yet. Say hello to start.') }}</p>@endforelse</div>
