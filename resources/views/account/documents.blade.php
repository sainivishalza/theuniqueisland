<x-panel title="{{ __('Documents') }}">
    <div class="panel-page max-w-4xl"><h1 class="text-4xl font-bold">{{ __('Ownership documents') }}</h1><div class="gold-rule mt-3"></div>
        @if ($incoming->isNotEmpty())<h2 class="mt-8 text-2xl">{{ __('Requests for your islands') }}</h2>
            <div class="mt-3 space-y-3">@foreach ($incoming as $r)<article class="card p-5 text-sm"><p><strong>{{ $r->user->name }}</strong> ({{ $r->user->email }}) {{ __('asks to see the documents for :name.', ['name' => $r->island->getTranslation('title', 'en')]) }}</p>
                <p class="mt-1 text-navy/70">{{ $r->open() ? 'Open until '.$r->expires_at->format('j M Y') : ucfirst($r->status === 'approved' ? 'expired' : $r->status) }}</p>
                <div class="mt-3 flex gap-2">@foreach (['approve' => 'Share for '.\App\Models\DocumentRequest::DAYS.' days', 'decline' => 'Decline'] as $value => $label)<form method="POST" action="{{ route('documents.decide', $r) }}" hx-boost="false">@csrf<input type="hidden" name="decision" value="{{ $value }}"><button class="{{ $value === 'approve' ? 'btn-primary' : 'btn-ghost' }}">{{ $label }}</button></form>@endforeach</div></article>@endforeach</div>@endif
        <h2 class="mt-8 text-2xl">{{ __('Your requests') }}</h2>
        <div class="mt-3 space-y-3">@forelse ($mine as $r)<article class="card p-5 text-sm"><a class="font-semibold underline" href="{{ route('islands.show', $r->island->slug) }}">{{ $r->island->getTranslation('title', 'en') }}</a>
            @if ($r->open())<p class="mt-1">{{ __('Open until :date. Check them with your own lawyer.', ['date' => $r->expires_at->translatedFormat('j M Y')]) }}</p>
                <ul class="mt-2">@forelse ($r->island->getMedia('documents') as $doc)<li><a class="inline-flex min-h-11 items-center underline" hx-boost="false" href="{{ route('documents.download', [$r, $doc->id]) }}">{{ $doc->file_name }}</a></li>@empty<li>{{ __('The host has not uploaded documents.') }}</li>@endforelse</ul>
            @else<p class="mt-1 text-navy/70">{{ ['pending' => 'Waiting for the host', 'declined' => 'Declined', 'approved' => 'Access ended'][$r->status] ?? $r->status }}</p>@endif</article>
        @empty<p>{{ __('No requests yet. Ask from an island page.') }}</p>@endforelse</div></div>
</x-panel>
