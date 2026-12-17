<x-app-layout title="Questions">
    <div class="mx-auto max-w-5xl px-4 py-10"><h1 class="text-4xl font-bold">Visitor questions</h1><div class="gold-rule mt-3"></div>
        <div class="mt-6"><x-host-nav active="questions" /></div>
        @if (session('status'))<p class="mt-4 alert alert-success">{{ session('status') }}</p>@endif
        <p class="mt-4 text-sm text-navy/70">Questions stay private until you answer them. An answered question is shown on the island page for everyone.</p>
        <div class="mt-6 space-y-4">@forelse ($questions as $q)
            <article class="card p-5"><p class="text-xs text-navy/70">{{ $q->island->getTranslation('title', 'en') }} · {{ $q->asker_name ?: 'A visitor' }} · {{ $q->created_at->diffForHumans() }} · {{ $q->status === 'published' ? 'Published' : 'Waiting for your answer' }}</p>
                <p class="mt-2 whitespace-pre-line font-semibold">{{ $q->question }}</p>
                <form method="POST" action="{{ route('host.questions.answer', $q) }}" class="mt-3 space-y-2">@csrf<textarea name="answer" rows="3" required minlength="2" maxlength="1500" class="field" placeholder="Your answer">{{ $q->answer }}</textarea>
                    <button class="btn-primary !py-2">{{ $q->status === 'published' ? 'Update answer' : 'Publish answer' }}</button></form>
                <form method="POST" action="{{ route('host.questions.hide', $q) }}" class="mt-2">@csrf @method('DELETE')<button class="text-xs underline">Remove this question</button></form></article>
        @empty<p class="text-navy/70">No questions yet.</p>@endforelse</div>
        <div class="mt-6">{{ $questions->links() }}</div></div>
</x-app-layout>
