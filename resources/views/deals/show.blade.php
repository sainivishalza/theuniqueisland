<x-panel :title="__('Deal chat')">
    <div class="panel-page max-w-4xl">
        <div class="panel-hero"><p class="text-xs uppercase tracking-[0.25em] text-gold">{{ __('Deal chat') }}</p><h1>{{ $deal->island?->getTranslation('title', 'en') ?? __('Island deal') }}</h1></div>
        @if (session('status'))<p class="mt-4 alert alert-success">{{ session('status') }}</p>@endif
        <p class="mt-4 text-sm text-navy/70">{{ __('Only the people in this deal and our team can read this chat. Never pay a deposit before an independent lawyer has checked the title.') }}</p>
        <div class="mt-6" hx-get="{{ route('deals.messages', $deal) }}" hx-trigger="every 10s [document.visibilityState === 'visible']" hx-swap="innerHTML" aria-live="polite">
            @include('deals.partials.messages', ['messages' => $messages, 'deal' => $deal])
        </div>
        <form method="POST" action="{{ route('deals.messages.store', $deal) }}" class="mt-4 space-y-2" id="latest">@csrf
            <label for="deal-body" class="sr-only">{{ __('Your message') }}</label>
            <textarea id="deal-body" name="body" rows="3" required maxlength="3000" class="field" placeholder="{{ __('Your message') }}">{{ old('body') }}</textarea>
            @error('body')<p class="alert alert-error">{{ $message }}</p>@enderror
            <button class="btn-primary !py-2">{{ __('Send') }}</button>
        </form>
    </div>
</x-panel>
