<x-app-layout :title="__('Questions and answers')">
    <div class="mx-auto max-w-4xl px-4 py-12">
        <h1 class="text-4xl font-bold">{{ __('Questions and answers') }}</h1><div class="gold-rule mt-3"></div>
        <p class="mt-4 text-navy/70">{{ __('Questions other visitors asked about buying and renting islands, answered by our team.') }}</p>
        @if (session('status'))<p class="mt-4 alert alert-success">{{ session('status') }}</p>@endif
        <div class="mt-8 space-y-4">@forelse ($questions as $q)
            <article class="card p-5"><h2 class="font-semibold">{{ $q->question }}</h2><p class="mt-2 whitespace-pre-line text-sm">{{ $q->answer }}</p></article>
        @empty<p class="text-navy/70">{{ __('No questions answered yet. Ask the first one below.') }}</p>@endforelse</div>
        <div class="mt-6">{{ $questions->links() }}</div>
        <form method="POST" action="{{ route('questions.store') }}" class="card mt-10 space-y-3 p-5">@csrf
            <h2 class="font-semibold">{{ __('Ask a question') }}</h2>
            <label class="block text-sm" for="q-question">{{ __('Your question') }}</label>
            <textarea id="q-question" name="question" rows="3" required minlength="10" maxlength="500" class="field">{{ old('question') }}</textarea>
            @error('question')<p class="alert alert-error">{{ $message }}</p>@enderror
            <label class="block text-sm" for="q-name">{{ __('Your first name (optional)') }}</label>
            <input id="q-name" name="asker_name" maxlength="80" class="field" value="{{ old('asker_name') }}">
            <p class="text-xs text-navy/70">{{ __('Please leave out your email, phone and anything private: questions and answers are public. For a private conversation, use Ask us in your account.') }}</p>
            <x-turnstile /><button class="btn-primary !py-2">{{ __('Send question') }}</button>
        </form>
    </div>
</x-app-layout>
