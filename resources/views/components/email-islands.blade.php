@props(['slugs'])
@if (app(\App\Settings\PanelSettings::class)->email_islands && $slugs)
    <form method="POST" action="{{ route('islands.email') }}" hx-boost="false" {{ $attributes->merge(['class' => 'card grid max-w-md gap-3 p-5']) }} data-email-islands>@csrf <x-honeypot />
        <h2 class="text-lg font-semibold">{{ __('Email me these islands') }}</h2>
        @foreach ($slugs as $slug)<input type="hidden" name="i[]" value="{{ $slug }}">@endforeach
        <x-field name="email" :label="__('Your email')" type="email" required maxlength="190" autocomplete="email" />
        <x-turnstile /><button class="btn-primary">{{ __('Send the list') }}</button>
        <p class="text-xs text-navy/70">{{ __('One email with these islands. Your address is not added to any list.') }}</p>
    </form>
@endif
