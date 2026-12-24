@php $box = 'border:1px solid rgba(128,128,128,.25);border-radius:12px;padding:14px'; @endphp
<div style="display:grid;gap:14px;font-size:14px">
    @if ($draft->handoff_reason)
        <div style="{{ $box }};font-weight:600">{{ $draft->status === 'handed_off' ? 'Handed to you: ' : '' }}{{ $draft->handoff_reason }}</div>
    @endif
    {{-- Its own scroll bar, sized to the screen. column-reverse makes it open at the newest message. --}}
    <div data-thread tabindex="0" style="display:flex;flex-direction:column-reverse;max-height:58vh;overflow-y:auto;overscroll-behavior:contain;padding-inline-end:4px">
    <div style="display:grid;gap:10px">
    <div style="{{ $box }}">
        <div style="font-weight:600;margin-bottom:6px">{{ in_array($draft->source_type, \App\Support\Agent\Outreach::TYPES, true) ? 'What the agent was told' : 'Their message'.($draft->to_email ? ' from '.$draft->to_email : '') }}</div>
        <div style="white-space:pre-line;overflow-wrap:anywhere">{{ $draft->incoming }}</div>
    </div>
    @if ($draft->body)
        <div style="{{ $box }}">
            <div style="font-weight:600;margin-bottom:6px">{{ $draft->status === 'sent' ? 'Sent reply' : 'Reply the agent wrote' }}</div>
            <div style="white-space:pre-line;overflow-wrap:anywhere">{{ $draft->body }}</div>
        </div>
    @endif
    </div>
    </div>
    <div style="opacity:.7;font-size:12px">Written {{ $draft->created_at->format('j M Y, H:i') }} UTC{{ $draft->model ? ' by '.$draft->model : '' }}{{ $draft->reviewer ? '. Reviewed by '.$draft->reviewer->name : '' }}</div>
</div>
