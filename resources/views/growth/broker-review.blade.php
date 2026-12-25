<x-app-layout :title="__('Review :name', ['name' => $deal->host->display_name])">
    <div class="mx-auto max-w-xl px-4 py-10"><h1 class="text-3xl font-bold">{{ __('How did :name do?', ['name' => $deal->host->display_name]) }}</h1><div class="gold-rule mt-3"></div>
        @if (session('status'))<p class="alert-success mt-4" role="status">{{ session('status') }}</p>@endif
        @if ($errors->any())<div class="alert-error mt-4" role="alert">{{ $errors->first() }}</div>@endif
        @if ($done && ! session('status'))<p class="mt-6">{{ __('Thank you, we already have your review.') }}</p>
        @elseif (! $done)
            <form method="POST" action="{{ request()->fullUrl() }}" hx-boost="false" class="card mt-6 grid gap-3 p-5">@csrf
                <x-field name="name" :label="__('Your name as it should appear')" required maxlength="120" :value="$deal->buyer_name" />
                <label class="block text-sm font-medium">{{ __('Rating') }}<select name="rating" required class="field mt-1">@foreach ([5 => __('Excellent'), 4 => __('Good'), 3 => __('Fair'), 2 => __('Poor'), 1 => __('Very poor')] as $value => $label)<option value="{{ $value }}">{{ $value }} · {{ $label }}</option>@endforeach</select></label>
                <x-field name="body" :label="__('What was it like to work with them? (optional)')" rows="4" maxlength="2000" />
                <div><button class="btn-primary">{{ __('Send review') }}</button></div>
            </form>
        @endif
    </div>
</x-app-layout>
