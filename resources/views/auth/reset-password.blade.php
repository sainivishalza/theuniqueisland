<x-app-layout title="Choose a new password">
    <div class="mx-auto max-w-md px-4 py-16"><h1 class="text-4xl font-bold">Choose a new password</h1><div class="gold-rule mt-3"></div>
        <form method="POST" action="{{ route('password.update') }}" hx-boost="false" class="mt-8 space-y-4">@csrf
            @if ($errors->any())<ul class="rounded-xl bg-red-50 p-3 text-sm text-red-700">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>@endif
            <input type="hidden" name="token" value="{{ $token }}">
            <input name="email" type="email" value="{{ old('email', $email) }}" required class="w-full rounded-xl border-navy/20">
            <input name="password" type="password" placeholder="New password (10+ characters)" required class="w-full rounded-xl border-navy/20">
            <input name="password_confirmation" type="password" placeholder="Confirm password" required class="w-full rounded-xl border-navy/20">
            <button class="btn-primary w-full">Update password</button></form></div>
</x-app-layout>
