@php
    $who = \App\Support\MailText::correspondent($message);
    $island = \App\Support\MailText::island($message);
    $name = $who['name'] ?: $who['email'];
    $box = 'border:1px solid rgba(128,128,128,.25);border-radius:12px;padding:14px';
@endphp
<div style="display:grid;gap:14px;font-size:14px">
    <div style="display:flex;gap:12px;align-items:center;{{ $box }}">
        <div aria-hidden="true" style="flex:none;width:44px;height:44px;border-radius:50%;background:var(--primary-600);color:white;display:flex;align-items:center;justify-content:center;font-weight:700">{{ mb_strtoupper(mb_substr($name, 0, 1)) }}</div>
        <div style="min-width:0;flex:1">
            <div style="font-weight:600">{{ $message->direction === 'in' ? '' : 'To ' }}{{ $name }}</div>
            <div style="opacity:.7;overflow-wrap:anywhere"><a href="mailto:{{ $who['email'] }}">{{ $who['email'] }}</a></div>
        </div>
        <div style="text-align:right;opacity:.7;font-size:12px">
            <div>{{ $message->direction === 'in' ? 'Received' : 'Sent' }}</div><div>{{ $message->sent_at->format('j M Y, H:i') }} UTC</div>
            @if ($message->host)<div>Broker: {{ $message->host->display_name }}</div>@endif
        </div>
    </div>
    @php $wa = \App\Support\MailText::whatsapp($message); @endphp
    @if ($wa)<a href="{{ $wa }}" target="_blank" rel="noopener noreferrer" style="{{ $box }};text-decoration:none;font-weight:600">Reply on WhatsApp</a>@endif
    @if ($island)
        <a href="{{ route('islands.show', $island->slug) }}" target="_blank" rel="noopener" style="display:flex;gap:12px;align-items:center;{{ $box }}">
            @if ($island->getFirstMediaUrl('photos', 'thumb'))<img src="{{ $island->getFirstMediaUrl('photos', 'thumb') }}" alt="" style="width:96px;height:68px;object-fit:cover;border-radius:8px">@endif
            <span><span style="display:block;font-weight:600">{{ $island->getTranslation('title', 'en') }}</span>
                <span style="opacity:.7">{{ $island->sale_price ? $island->sale_currency.' '.number_format((float) $island->sale_price) : 'Price on request' }}</span>
                <span style="display:block;text-decoration:underline;font-size:12px">View listing</span></span>
        </a>
    @endif
    <div style="white-space:pre-wrap;overflow-wrap:anywhere;line-height:1.65;{{ $box }}">{!! \App\Support\MailText::html($message->body) !!}</div>
    @php $others = \App\Support\MailText::conversation($message); @endphp
    @if ($others->isNotEmpty())
        <div style="font-weight:600">Conversation with {{ $name }} ({{ $others->count() }} more)</div>
        @foreach ($others as $other)
            <details style="{{ $box }}"><summary style="cursor:pointer">{{ $other->direction === 'in' ? 'Received' : 'Sent' }} {{ $other->sent_at->format('j M, H:i') }} &middot; {{ $other->subject ?: '(no subject)' }}</summary>
                <div style="white-space:pre-wrap;overflow-wrap:anywhere;line-height:1.6;margin-top:10px">{!! \App\Support\MailText::html($other->body) !!}</div></details>
        @endforeach
    @endif
</div>
