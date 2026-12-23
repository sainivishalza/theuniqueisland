<x-app-layout :title="__('Register')">
    <div class="mx-auto max-w-md px-4 py-16"><h1 class="text-4xl font-bold">{{ __('Create your account') }}</h1><div class="gold-rule mt-3"></div>
        <form method="POST" action="{{ route('register') }}" hx-boost="false" class="mt-8 space-y-4">@csrf
            @if ($errors->any())<ul class="alert alert-error">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>@endif
            <x-field name="name" :label="__('Name')" required autocomplete="name" />
            <x-field name="email" :label="__('Email')" type="email" required autocomplete="email" />
            <x-field name="password" :label="__('Password')" type="password" required autocomplete="new-password" />
            <x-field name="password_confirmation" :label="__('Confirm password')" type="password" required autocomplete="new-password" />
            <x-turnstile /><button class="btn-primary w-full">{{ __('Register') }}</button>
        </form>
        @if (Route::has('auth.google'))<a href="{{ route('auth.google') }}" hx-boost="false" class="btn-ghost mt-4 w-full">{{ __('Continue with Google') }}</a>@endif
        <p class="mt-4 text-sm">{{ __('Already registered?') }} <a class="underline" href="{{ route('login') }}">{{ __('Log in') }}</a></p></div>
</x-app-layout>
