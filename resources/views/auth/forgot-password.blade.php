<x-app-layout title="{{ __('Forgot password') }}">
    <div class="mx-auto max-w-md px-4 py-16"><h1 class="text-4xl font-bold">{{ __('Reset your password') }}</h1><div class="gold-rule mt-3"></div>
        @if (session('status'))<p class="mt-6 alert alert-success">{{ session('status') }}</p>@endif
        <form method="POST" action="{{ route('password.email') }}" hx-boost="false" class="mt-8 space-y-4">@csrf
            @error('email')<p class="text-sm text-danger">{{ $message }}</p>@enderror
            <input name="email" type="email" value="{{ old('email') }}" placeholder="{{ __('Email') }}" required class="field">
            <button class="btn-primary w-full">{{ __('Email me a reset link') }}</button></form></div>
</x-app-layout>
