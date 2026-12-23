<x-app-layout :title="__('Log in')">
    <div class="mx-auto max-w-md px-4 py-16"><h1 class="text-4xl font-bold">{{ __('Log in') }}</h1><div class="gold-rule mt-3"></div>
        @if (session('status'))<p class="mt-6 alert alert-success">{{ session('status') }}</p>@endif
        <form method="POST" action="{{ route('login') }}" hx-boost="false" class="mt-8 space-y-4">@csrf
            @if ($errors->any())<ul class="alert alert-error">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>@endif
            <x-field name="email" :label="__('Email')" type="email" required autocomplete="email" />
            <x-field name="password" :label="__('Password')" type="password" required autocomplete="current-password" />
            <button class="btn-primary w-full">{{ __('Log in') }}</button>
        </form>
        <p class="mt-3 text-sm"><a class="underline" href="{{ route('password.request') }}">{{ __('Forgot your password?') }}</a></p>
        @if (Route::has('auth.google'))<a href="{{ route('auth.google') }}" hx-boost="false" class="btn-ghost mt-4 w-full">{{ __('Continue with Google') }}</a>@endif
        <p class="mt-4 text-sm">{{ __('New here?') }} <a class="underline" href="{{ route('register') }}">{{ __('Create an account') }}</a></p></div>
</x-app-layout>
