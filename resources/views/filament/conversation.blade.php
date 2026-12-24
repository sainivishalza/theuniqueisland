@php
    $box = 'border:1px solid rgba(128,128,128,.25);border-radius:12px;padding:14px';
    $channel = \App\Models\Conversation::CHANNELS[$conversation->channel] ?? $conversation->channel;
@endphp
<div style="display:grid;gap:12px;font-size:14px">
    <div style="opacity:.75">Channel: <strong>{{ $channel }}</strong> &middot; {{ $conversation->contact_key }}@if ($conversation->host) &middot; Broker: {{ $conversation->host->display_name }}@endif</div>
    @forelse ($thread as $message)
        <div style="{{ $box }};{{ $message['direction'] === 'out' ? 'margin-left:12%' : 'margin-right:12%' }}">
            <div style="font-size:12px;opacity:.7;margin-bottom:6px">
                {{ $message['direction'] === 'in' ? 'Received' : 'Sent' }}{{ $message['kind'] === 'comment' ? ' comment' : '' }} &middot; {{ $message['at']?->format('j M Y, H:i') }} UTC
                @if ($message['subject']) &middot; {{ $message['subject'] }}@endif
            </div>
            <div style="white-space:pre-wrap;overflow-wrap:anywhere;line-height:1.6">{!! \App\Support\MailText::html($message['body']) !!}</div>
            @if (! empty($message['file']))<div style="margin-top:6px"><a href="{{ $message['file']['url'] }}" style="text-decoration:underline">File: {{ $message['file']['name'] }}</a></div>@endif
        </div>
    @empty
        <div style="{{ $box }}">No messages yet.</div>
    @endforelse
    @if ($draft)
        <div style="{{ $box }};border-style:dashed">
            <div style="font-weight:600;margin-bottom:6px">The agent's draft reply (not sent)</div>
            <div style="white-space:pre-wrap;overflow-wrap:anywhere;line-height:1.6">{{ $draft->body }}</div>
            <div style="font-size:12px;opacity:.7;margin-top:6px">Use "Reply by {{ $channel }}" to check, edit and send it.</div>
        </div>
    @endif
</div>
