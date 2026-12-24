@php
    $box = 'border:1px solid rgba(128,128,128,.25);border-radius:12px;padding:10px 12px';
    $channel = \App\Models\Conversation::CHANNELS[$conversation->channel] ?? $conversation->channel;
@endphp
<div style="display:grid;gap:10px;font-size:14px">
    <div style="display:flex;gap:12px;align-items:center;justify-content:space-between">
        <div style="opacity:.75;min-width:0;overflow-wrap:anywhere">Channel: <strong>{{ $channel }}</strong> @if ($conversation->handle()) &middot; {{ $conversation->handle() }}@endif @if ($conversation->host) &middot; Broker: {{ $conversation->host->display_name }}@endif</div>
        <button type="button" wire:click="$refresh" style="flex:none;padding:6px 12px;border:1px solid rgba(128,128,128,.35);border-radius:8px;font-weight:600">&#8635; Refresh</button>
    </div>
    {{-- Its own scroll bar, sized to the screen. column-reverse makes it open at the newest message. --}}
    <div data-thread tabindex="0" style="display:flex;flex-direction:column-reverse;max-height:58vh;overflow-y:auto;overscroll-behavior:contain;padding-inline-end:4px">
    <div style="display:grid;gap:8px">
    @forelse ($thread as $message)
        <div style="{{ $box }};{{ $message['direction'] === 'out' ? 'margin-left:12%' : 'margin-right:12%' }}">
            <div style="font-size:12px;opacity:.7;margin-bottom:6px">
                {{ $message['direction'] === 'in' ? 'Received' : 'Sent' }}{{ $message['kind'] === 'comment' ? ' comment' : '' }} &middot; {{ $message['at']?->format('j M Y, H:i') }} UTC
                @if ($message['subject']) &middot; {{ $message['subject'] }}@endif
            </div>
            <div style="white-space:pre-wrap;overflow-wrap:anywhere;line-height:1.5">{!! \App\Support\MailText::html($message['body']) !!}</div>
            @if (! empty($message['file']))<div style="margin-top:6px"><a href="{{ $message['file']['url'] }}" style="text-decoration:underline">File: {{ $message['file']['name'] }}</a></div>@endif
        </div>
    @empty
        <div style="{{ $box }}">No messages yet.</div>
    @endforelse
    @if ($draft)
        <div style="{{ $box }};border-style:dashed">
            <div style="font-weight:600;margin-bottom:6px">The agent's draft reply (not sent)</div>
            <div style="white-space:pre-wrap;overflow-wrap:anywhere;line-height:1.5">{{ $draft->body }}</div>
            <div style="font-size:12px;opacity:.7;margin-top:6px">Use "Reply" to check, edit and send it.</div>
        </div>
    @endif
    </div>
    </div>
</div>
