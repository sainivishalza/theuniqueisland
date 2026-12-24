<x-panel title="{{ __('Questions') }}">
    <div class="panel-page max-w-5xl"><div class="panel-hero"><p class="text-xs uppercase tracking-[0.25em] text-gold">{{ __('Hosting') }}</p><h1>{{ __('Visitor questions') }}</h1></div>
        @if (session('status'))<p class="mt-4 alert alert-success">{{ session('status') }}</p>@endif
        <p class="mt-4 text-sm text-navy/70">{{ __('Questions stay private until you answer them. An answered question is shown on the island page for everyone.') }}</p>
        <div class="mt-6 space-y-4">@forelse ($questions as $q)
            <article class="card p-5"><p class="text-xs text-navy/70">{{ $q->island->getTranslation('title', 'en') }} · {{ $q->asker_name ?: 'A visitor' }} · {{ $q->created_at->diffForHumans() }} · {{ ['published' => __('Published'), 'review' => __('Answered, our team checks it before it is shown')][$q->status] ?? __('Waiting for your answer') }}</p>
                <p class="mt-2 whitespace-pre-line font-semibold">{{ $q->question }}</p>
                <form method="POST" action="{{ route('host.questions.answer', $q) }}" class="mt-3 space-y-2">@csrf<textarea name="answer" rows="3" required minlength="2" maxlength="1500" class="field" placeholder="{{ __('Your answer') }}">{{ $q->answer }}</textarea>
                    <button class="btn-primary !py-2">{{ $q->answer ? __('Update answer') : __('Send answer') }}</button></form>
                <form method="POST" action="{{ route('host.questions.hide', $q) }}" class="mt-2">@csrf @method('DELETE')<button class="text-xs underline">{{ __('Remove this question') }}</button></form></article>
        @empty<div class="card p-10 text-center"><svg viewBox="0 0 24 24" class="icon mx-auto h-10 w-10 text-teal-ink" aria-hidden="true"><path d="M4 5h16v12H8l-4 4zM8 9h8M8 12h5"/></svg><p class="mt-3 font-display text-2xl">{{ __('No questions yet.') }}</p><p class="mx-auto mt-2 max-w-md text-sm text-navy/70">{{ __('Visitors can ask a public question on each island page. You can answer it here.') }}</p></div>@endforelse</div>
        <div class="mt-6">{{ $questions->links() }}</div></div>
</x-panel>
