<x-app-layout title="Confirm it is you">
    <div class="mx-auto max-w-md px-4 py-16"><h1 class="text-3xl font-bold">Enter your code</h1><div class="gold-rule mt-3"></div>
        <p class="mt-4 text-sm">Open your authenticator app and enter the 6-digit code for this site. Lost your phone? Use one of your recovery codes instead.</p>
        <form method="POST" action="{{ route('two-factor.verify') }}" class="mt-6 space-y-3" hx-boost="false">@csrf
            @error('code')<p class="alert alert-error">{{ $message }}</p>@enderror
            <input name="code" inputmode="numeric" autocomplete="one-time-code" autofocus required maxlength="32" class="field" placeholder="123456 or a recovery code" aria-label="Authenticator or recovery code">
            <button class="btn-primary w-full">Sign in</button></form></div>
</x-app-layout>
