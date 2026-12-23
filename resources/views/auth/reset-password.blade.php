<x-app-layout title="{{ __('Choose a new password') }}">
    <div class="mx-auto max-w-md px-4 py-16"><h1 class="text-4xl font-bold">{{ __('Choose a new password') }}</h1><div class="gold-rule mt-3"></div>
        <form method="POST" action="{{ route('password.update') }}" hx-boost="false" class="mt-8 space-y-4">@csrf
            @if ($errors->any())<ul class="alert alert-error">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>@endif
            <input type="hidden" name="token" value="{{ $token }}">
            <x-field name="email" :label="__('Email')" type="email" :value="$email" required autocomplete="email" />
            <x-field name="password" :label="__('New password (10+ characters)')" type="password" required autocomplete="new-password" />
            <x-field name="password_confirmation" :label="__('Confirm password')" type="password" required autocomplete="new-password" />
            <button class="btn-primary w-full">{{ __('Update password') }}</button></form></div>
</x-app-layout>
