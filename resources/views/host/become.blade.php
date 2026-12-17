<x-app-layout title="Become a host" description="List your island for sale or rent.">
    <div class="mx-auto max-w-3xl px-4 py-10"><h1 class="text-4xl font-bold">List your island</h1><div class="gold-rule mt-3"></div>
        <p class="mt-4">Reach buyers and renters worldwide. Every host is reviewed, and every listing is checked before it goes live. We never take payments or deposits on this site.</p>
        @if (session('status'))<p class="mt-6 rounded-xl bg-teal/10 p-3 text-sm text-teal-ink">{{ session('status') }}</p>@endif
        @guest
            <div class="mt-8 flex gap-3"><x-button :href="route('register')">Create an account</x-button><x-button variant="ghost" :href="route('login')">Log in</x-button></div>
        @elseif ($host && $host->status === 'approved')
            <x-button class="mt-8" :href="route('host.dashboard')">Open host dashboard</x-button>
        @elseif ($host)
            <p class="mt-8 rounded-2xl bg-sand p-6">Your application is <strong>{{ $host->status }}</strong>. {{ $host->status === 'pending' ? 'We will email you when it has been reviewed.' : 'Contact us if you think this is a mistake.' }}</p>
        @else
            <form method="POST" action="{{ route('host.apply') }}" enctype="multipart/form-data" hx-boost="false" class="mt-8 space-y-4">@csrf
                @if ($errors->any())<ul class="rounded-xl bg-red-50 p-3 text-sm text-red-700">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>@endif
                <input name="display_name" value="{{ old('display_name') }}" placeholder="Display name" required class="w-full rounded-xl border-navy/20">
                <input name="company" value="{{ old('company') }}" placeholder="Company (optional)" class="w-full rounded-xl border-navy/20">
                <input name="licence_no" value="{{ old('licence_no') }}" placeholder="Broker licence number (optional)" class="w-full rounded-xl border-navy/20">
                <textarea name="bio" rows="4" required minlength="30" placeholder="Tell buyers about yourself and your experience" class="w-full rounded-xl border-navy/20">{{ old('bio') }}</textarea>
                <label class="block text-sm font-semibold">ID or business licence (PDF, JPG or PNG, max 10 MB)<input type="file" name="id_document" required accept=".pdf,.jpg,.jpeg,.png" class="mt-1 w-full"></label>
                <p class="text-xs text-navy/70">Your document is stored privately and only seen by our review team.</p>
                <button class="btn-primary">Submit application</button>
            </form>
        @endguest
    </div>
</x-app-layout>
