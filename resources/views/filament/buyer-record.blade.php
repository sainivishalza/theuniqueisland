@php $box = 'border:1px solid rgba(128,128,128,.25);border-radius:12px;padding:12px'; @endphp
<div style="display:grid;gap:12px;font-size:14px">
    <div style="{{ $box }}"><strong>{{ $email }}</strong></div>
    <div style="{{ $box }}"><strong>Enquiries ({{ $enquiries->count() }})</strong>
        @foreach ($enquiries as $e)<div style="margin-top:8px">{{ $e->created_at->format('j M Y') }} &middot; {{ $e->island?->getTranslation('title', 'en') }} &middot; {{ $e->type }} &middot; {{ $e->status }}<div style="opacity:.75">{{ \Illuminate\Support\Str::limit($e->message, 200) }}</div></div>@endforeach
    </div>
    <div style="{{ $box }}"><strong>Deals ({{ $deals->count() }})</strong>
        @foreach ($deals as $d)<div style="margin-top:8px">{{ $d->island?->getTranslation('title', 'en') ?? 'No island' }} &middot; {{ \App\Models\Deal::STAGES[$d->stage] ?? $d->stage }}@if ($d->sale_value) &middot; {{ $d->currency }} {{ number_format((float) $d->sale_value) }}@endif &middot; checklist {{ count($d->checklist ?? []) }}/{{ count(\App\Models\Deal::CHECKLIST) }}</div>@endforeach
    </div>
    <div style="{{ $box }}"><strong>Mail and files ({{ $mail->count() }})</strong>
        @foreach ($mail as $m)<div style="margin-top:8px">{{ $m->sent_at->format('j M Y') }} &middot; {{ $m->direction === 'in' ? 'Received' : ($m->direction === 'due' ? 'Scheduled' : 'Sent') }} &middot; {{ $m->subject }}@if ($m->attachments) &middot; files: {{ collect($m->attachments)->pluck('name')->implode(', ') }}@endif</div>@endforeach
    </div>
</div>
