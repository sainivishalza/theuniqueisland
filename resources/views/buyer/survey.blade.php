<x-app-layout :title="__('One quick question')">
    <div class="mx-auto max-w-xl px-4 py-10"><h1 class="text-3xl font-bold">{{ __('What stopped you buying?') }}</h1><div class="gold-rule mt-3"></div>
        @if (session('status'))<p class="alert-success mt-4" role="status">{{ session('status') }}</p>
        @elseif ($done)<p class="mt-6">{{ __('Thank you, we already have your answer.') }}</p>
        @else
            <p class="mt-4 text-sm">{{ __('One answer is enough. It helps us find islands that suit buyers like you.') }}</p>
            <form method="POST" action="{{ request()->fullUrl() }}" hx-boost="false" class="card mt-6 grid gap-2 p-5">@csrf
                @foreach (\App\Models\SurveyAnswer::REASONS as $key => $label)<label class="flex items-center gap-2 text-sm"><input type="radio" name="reason" value="{{ $key }}" required> {{ __($label) }}</label>@endforeach
                <x-field name="note" :label="__('Anything to add? (optional)')" rows="3" maxlength="2000" />
                <div><button class="btn-primary">{{ __('Send') }}</button></div>
            </form>
        @endif
    </div>
</x-app-layout>
