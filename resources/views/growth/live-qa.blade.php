<x-app-layout :title="__('Live questions and answers')" :description="__('Join our monthly online session about buying and renting private islands, and send your question in advance.')">
    <div class="mx-auto max-w-2xl px-4 py-10"><h1 class="text-4xl font-bold">{{ __('Live questions and answers') }}</h1><div class="gold-rule mt-3"></div>
        @if (session('status'))<p class="alert-success mt-4" role="status">{{ session('status') }}</p>@endif
        @if ($errors->any())<div class="alert-error mt-4" role="alert">{{ $errors->first() }}</div>@endif
        <p class="mt-6">{{ __('Once a month we answer questions about buying, renting and owning a private island, live and online. Sign up and we will email you the link.') }}</p>
        @if ($on)<p class="mt-3 font-semibold">{{ __('Next session: :date', ['date' => $on->format('l j F Y, H:i')]) }} UTC</p>@else<p class="mt-3 text-sm text-navy/70">{{ __('The next date is being planned. Sign up and we will tell you when it is set.') }}</p>@endif
        @if ($note)<p class="mt-2 whitespace-pre-line text-sm">{{ $note }}</p>@endif
        <form method="POST" action="{{ route('live-qa.join') }}" hx-boost="false" class="card mt-6 grid gap-3 p-5">@csrf <x-honeypot />
            <x-field name="name" :label="__('Your name')" required maxlength="120" autocomplete="name" />
            <x-field name="email" :label="__('Your email')" type="email" required maxlength="160" autocomplete="email" />
            <x-field name="question" :label="__('Your question (optional)')" rows="3" maxlength="1000" />
            <div><x-turnstile /><button class="btn-primary">{{ __('Sign me up') }}</button></div>
        </form>
    </div>
</x-app-layout>
