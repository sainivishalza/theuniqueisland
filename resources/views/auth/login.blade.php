<x-app-layout title="login">
    <div class="mx-auto max-w-md px-4 py-16"><h1 class="text-4xl font-bold">{{ 'login' === 'login' ? 'Log in' : 'Create your account' }}</h1><div class="gold-rule mt-3"></div>
        @if (session('status'))<p class="mt-6 rounded-xl bg-teal/10 p-3 text-sm text-teal-ink">{{ session('status') }}</p>@endif
        <form method="POST" action="{{ route('login') }}" hx-boost="false" class="mt-8 space-y-4">@csrf
            @if ($errors->any())<ul class="rounded-xl bg-red-50 p-3 text-sm text-red-700">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>@endif
            @if ('login' === 'register')<input name="name" value="{{ old('name') }}" placeholder="Name" required class="w-full rounded-xl border-navy/20">@endif
            <input name="email" type="email" value="{{ old('email') }}" placeholder="Email" required class="w-full rounded-xl border-navy/20">
            <input name="password" type="password" placeholder="Password" required class="w-full rounded-xl border-navy/20">
            @if ('login' === 'register')<input name="password_confirmation" type="password" placeholder="Confirm password" required class="w-full rounded-xl border-navy/20">@endif
            <button class="btn-primary w-full">{{ 'login' === 'login' ? 'Log in' : 'Register' }}</button>
        </form>
        <p class="mt-3 text-sm"><a class="underline" href="{{ route('password.request') }}">Forgot your password?</a></p>
        @if (Route::has('auth.google'))<a href="{{ route('auth.google') }}" hx-boost="false" class="btn-ghost mt-4 w-full">Continue with Google</a>@endif
        <p class="mt-4 text-sm">{!! 'login' === 'login' ? 'New here? <a class="underline" href="'.route('register').'">Create an account</a>' : 'Already registered? <a class="underline" href="'.route('login').'">Log in</a>' !!}</p></div>
</x-app-layout>
