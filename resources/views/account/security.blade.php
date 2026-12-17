<x-app-layout title="Security">
    <div class="mx-auto max-w-2xl px-4 py-10"><h1 class="text-4xl font-bold">Security</h1><div class="gold-rule mt-3"></div>
        @if (session('status'))<p class="mt-4 alert alert-success">{{ session('status') }}</p>@endif
        @if (session('recovery_codes'))
            <section class="mt-6 rounded-2xl bg-gold/10 p-5"><h2 class="text-xl font-semibold">Save your recovery codes</h2>
                <p class="mt-1 text-sm">Each code works once if you lose your phone. They are shown <strong>only now</strong>: store them in a password manager.</p>
                <ul class="mt-3 grid grid-cols-2 gap-1 font-mono text-sm">@foreach (session('recovery_codes') as $c)<li>{{ $c }}</li>@endforeach</ul></section>
        @endif
        <section class="mt-8"><h2 class="text-2xl font-semibold">Two-factor sign-in</h2>
            @if ($enabled)
                <p class="mt-2 text-sm">It is <strong>on</strong>. You enter a code from your authenticator app each time you sign in. Recovery codes left: {{ $recoveryLeft }}.</p>
                <form method="POST" action="{{ route('security.disable') }}" class="mt-4 space-y-2" hx-boost="false">@csrf
                    @error('password')<p class="alert alert-error">{{ $message }}</p>@enderror @error('code')<p class="alert alert-error">{{ $message }}</p>@enderror
                    <input type="password" name="password" required autocomplete="current-password" placeholder="Your password" class="field"><input name="code" required placeholder="Authenticator code or recovery code" class="field">
                    <button class="btn-ghost">Turn off</button></form>
            @elseif ($secret)
                <p class="mt-2 text-sm">1. Scan this image with an authenticator app (Google Authenticator, Authy, 1Password...). 2. Enter the 6-digit code it shows.</p>
                <img src="{{ $qr }}" alt="QR code to add this site to your authenticator app" class="mt-3 h-48 w-48 rounded-xl bg-white p-2">
                <p class="mt-2 text-xs">Cannot scan? Enter this key by hand: <code class="break-all">{{ $secret }}</code></p>
                <form method="POST" action="{{ route('security.confirm') }}" class="mt-4 space-y-2" hx-boost="false">@csrf @error('code')<p class="alert alert-error">{{ $message }}</p>@enderror
                    <input name="code" inputmode="numeric" autocomplete="one-time-code" required maxlength="12" placeholder="6-digit code" class="field"><button class="btn-primary">Turn on</button></form>
            @else
                <p class="mt-2 text-sm">Protects your account (and your listings) even if your password leaks. You will need an authenticator app on your phone.</p>
                <form method="POST" action="{{ route('security.start') }}" class="mt-4" hx-boost="false">@csrf<button class="btn-primary">Set up two-factor sign-in</button></form>
            @endif</section></div>
</x-app-layout>
