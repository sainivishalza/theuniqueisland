<x-panel :title="__('Ask us')">
    <div class="panel-page max-w-4xl"><div class="panel-hero"><p class="text-xs uppercase tracking-[0.25em] text-gold">{{ __('My account') }}</p><h1>{{ __('Ask us') }}</h1></div>
        @if (session('status'))<p class="mt-4 alert alert-success">{{ session('status') }}</p>@endif
        <p class="mt-4 text-sm text-navy/70">{{ __('Our assistant answers straight away from the listings and our buying guides. When you need a person, our team answers here.') }}</p>
        @if ($chat->island)<p class="mt-2 text-sm">{{ __('About:') }} <a class="underline" href="{{ route('islands.show', $chat->island->slug) }}">{{ $chat->island->getTranslation('title', 'en') }}</a></p>@endif
        <div class="mt-6" hx-get="{{ route('account.assistant.messages') }}" hx-trigger="every 15s [document.visibilityState === 'visible']" hx-swap="innerHTML" aria-live="polite">
            @include('account.partials.assistant-messages', ['chat' => $chat])
        </div>
        <form method="POST" action="{{ route('account.assistant.store') }}" class="mt-4 space-y-2" id="latest">@csrf
            <label for="assistant-message" class="sr-only">{{ __('Your message') }}</label>
            <textarea id="assistant-message" name="message" rows="3" required maxlength="1000" class="field" placeholder="{{ __('Your message') }}">{{ old('message') }}</textarea>
            @error('message')<p class="alert alert-error">{{ $message }}</p>@enderror
            <button class="btn-primary !py-2">{{ __('Send') }}</button>
        </form>
        @if ($deals->isNotEmpty())
            <div class="mt-8"><p class="font-semibold">{{ __('Your deal chats') }}</p>
                <p class="mt-1 text-sm text-navy/70">{{ __('To talk with the broker, the partner firm and our team about a deal, open its chat.') }}</p>
                <ul class="mt-2 space-y-1 text-sm">@foreach ($deals as $deal)<li><a class="underline" href="{{ route('deals.show', $deal) }}">{{ $deal->island?->getTranslation('title', 'en') ?? __('Island deal') }}</a></li>@endforeach</ul></div>
        @endif
        <p class="mt-8 text-xs text-navy/70">{{ __('Never pay a deposit before an independent lawyer has checked the title.') }}</p>
    </div>
</x-panel>
