@php
    $thread = \App\Support\MailText::thread($message);
    // The card, the island and the WhatsApp link follow the person's newest email, not ours.
    $last = $thread->where('direction', 'in')->last() ?? $message;
    $who = \App\Support\MailText::correspondent($last);
    $name = $who['name'] ?: $who['email'];
    $island = \App\Support\MailText::island($last) ?? \App\Support\MailText::island($message);
    $wa = \App\Support\MailText::whatsapp($last);
    $box = 'border:1px solid rgba(128,128,128,.25);border-radius:12px;padding:12px 14px';
@endphp
<div style="display:grid;gap:12px;font-size:14px">
    <div style="display:flex;gap:12px;align-items:center;{{ $box }}">
        <div aria-hidden="true" style="flex:none;width:44px;height:44px;border-radius:50%;background:var(--primary-600);color:white;display:flex;align-items:center;justify-content:center;font-weight:700">{{ mb_strtoupper(mb_substr($name, 0, 1)) }}</div>
        <div style="min-width:0;flex:1">
            <div style="font-weight:600">{{ $name }}</div>
            <div style="opacity:.7;overflow-wrap:anywhere"><a href="mailto:{{ $who['email'] }}">{{ $who['email'] }}</a></div>
        </div>
        <div style="text-align:right;opacity:.7;font-size:12px">
            <div>{{ $thread->count() }} {{ $thread->count() === 1 ? 'email' : 'emails' }}</div>
            @if ($message->host)<div>Broker: {{ $message->host->display_name }}</div>@endif
        </div>
    </div>
    @if ($wa)<a href="{{ $wa }}" target="_blank" rel="noopener noreferrer" style="{{ $box }};text-decoration:none;font-weight:600">Reply on WhatsApp</a>@endif
    @if ($island)
        <a href="{{ route('islands.show', $island->slug) }}" target="_blank" rel="noopener" style="display:flex;gap:12px;align-items:center;{{ $box }}">
            @if ($island->getFirstMediaUrl('photos', 'thumb'))<img src="{{ $island->getFirstMediaUrl('photos', 'thumb') }}" alt="" style="width:96px;height:68px;object-fit:cover;border-radius:8px">@endif
            <span><span style="display:block;font-weight:600">{{ $island->getTranslation('title', 'en') }}</span>
                <span style="opacity:.7">{{ $island->sale_price ? $island->sale_currency.' '.number_format((float) $island->sale_price) : 'Price on request' }}</span>
                <span style="display:block;text-decoration:underline;font-size:12px">View listing</span></span>
        </a>
    @endif
    {{-- Oldest at the top. column-reverse makes the box open at the newest message. --}}
    <div data-thread tabindex="0" style="display:flex;flex-direction:column-reverse;max-height:55vh;overflow-y:auto;overscroll-behavior:contain;padding-inline-end:4px">
        <div style="display:grid;gap:8px">
            @foreach ($thread as $mail)
                <div style="{{ $box }};{{ $mail->direction === 'in' ? 'margin-inline-end:12%' : 'margin-inline-start:12%;background:rgba(128,128,128,.08)' }}">
                    <div style="font-size:12px;opacity:.7;margin-bottom:6px">
                        {{ ['in' => 'Received', 'due' => 'Scheduled'][$mail->direction] ?? ($mail->auto ? 'Sent automatically' : 'Sent') }} &middot; {{ $mail->sent_at->format('j M Y, H:i') }} UTC
                        @if ($mail->is_spam) &middot; <strong>Junk</strong>@endif
                        &middot; {{ $mail->subject ?: '(no subject)' }}
                    </div>
                    <div style="white-space:pre-wrap;overflow-wrap:anywhere;line-height:1.6">{!! \App\Support\MailText::html($mail->body) !!}</div>
                    @if (! empty($mail->attachments))<div style="font-size:12px;opacity:.7;margin-top:6px">Files: {{ collect($mail->attachments)->pluck('name')->implode(', ') }}</div>@endif
                </div>
            @endforeach
        </div>
    </div>
</div>
