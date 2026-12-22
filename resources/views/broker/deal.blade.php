<x-app-layout title="{{ __('Your enquiry') }}" description="Private page for a buyer.">
    <div class="mx-auto max-w-2xl space-y-6 px-4 py-10 sm:px-6">
        <h1 class="text-3xl font-bold">{{ __('Hello :name', ['name' => $deal->buyer_name]) }}</h1>
        @if ($deal->island)<p>{{ __('Your enquiry about') }} @if ($deal->island->status === 'live')<a class="inline-flex min-h-11 items-center underline" href="{{ route('islands.show', $deal->island->slug) }}">{{ $deal->island->getTranslation('title', 'en') }}</a>@else<strong>{{ $deal->island->getTranslation('title', 'en') }}</strong>@endif</p>@endif
        <ol class="space-y-2">
            @foreach (\App\Models\Deal::STAGES as $key => $label)
                @continue($key === 'lost' && $deal->stage !== 'lost')
                <li class="rounded-xl p-3 {{ $deal->stage === $key ? 'bg-sand font-semibold' : 'border border-navy/10' }}">{{ __($label) }}@if ($deal->stage === $key) ({{ __('now') }})@endif</li>
            @endforeach
        </ol>
        @if (session('status'))<p class="rounded-xl bg-sand p-3" role="status">{{ session('status') }}</p>@endif
        @if ($errors->any())<p class="rounded-xl bg-sand p-3" role="alert">{{ $errors->first() }}</p>@endif
        <form method="post" action="{{ $checklistUrl }}" class="space-y-2">@csrf
            <h2 class="text-xl font-semibold">{{ __('Before you buy') }}</h2>
            @foreach (\App\Models\Deal::CHECKLIST as $key => $label)<label class="flex min-h-11 items-center gap-2 text-sm"><input type="checkbox" name="done[]" value="{{ $key }}" class="h-5 w-5 flex-none" @checked(in_array($key, $deal->checklist ?? [], true))> {{ __($label) }}</label>@endforeach
            <button class="btn-ghost">{{ __('Save') }}</button>
        </form>
        <form method="post" action="{{ $uploadUrl }}" enctype="multipart/form-data" class="space-y-2">@csrf
            <h2 class="text-xl font-semibold">{{ __('Send us documents') }}</h2>
            <label class="block text-sm" for="files">{{ __('PDF, JPG or PNG; 10 MB each, 5 at most') }}</label>
            <input id="files" type="file" name="files[]" multiple required accept=".pdf,.jpg,.jpeg,.png" class="block w-full text-sm">
            <button class="btn-ghost">{{ __('Send files') }}</button>
        </form>
        <p class="text-sm text-navy/70">{{ __('Questions? Reply to our last email. We never ask you to pay a deposit through this site.') }}</p>
    </div>
</x-app-layout>
