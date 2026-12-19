<x-app-layout title="{{ __('Become a host') }}" description="List your island for sale or rent.">
    <div class="mx-auto max-w-3xl px-4 py-10"><h1 class="text-4xl font-bold">{{ __('List your island') }}</h1><div class="gold-rule mt-3"></div>
        <p class="mt-4">{{ __('Reach buyers and renters worldwide. Every host is reviewed, and every listing is checked before it goes live. We never take payments or deposits on this site.') }}</p>
        @if (session('status'))<p class="mt-6 alert alert-success">{{ session('status') }}</p>@endif
        @guest
            <div class="mt-8 flex gap-3"><x-button :href="route('register')">{{ __('Create an account') }}</x-button><x-button variant="ghost" :href="route('login')">{{ __('Log in') }}</x-button></div>
        @elseif ($host && $host->status === 'approved')
            <x-button class="mt-8" :href="route('host.dashboard')">{{ __('Open host dashboard') }}</x-button>
        @elseif ($host)
            <p class="mt-8 rounded-2xl bg-sand p-6">{{ __('Your application is') }} <strong>{{ $host->status }}</strong>. {{ $host->status === 'pending' ? 'We will email you when it has been reviewed.' : 'Contact us if you think this is a mistake.' }}</p>
        @else
            <form method="POST" action="{{ route('host.apply') }}" enctype="multipart/form-data" hx-boost="false" class="mt-8 space-y-4">@csrf
                @if ($errors->any())<ul class="alert alert-error">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>@endif
                <input name="display_name" value="{{ old('display_name') }}" placeholder="{{ __('Display name') }}" required class="field">
                <input name="company" value="{{ old('company') }}" placeholder="{{ __('Company (optional)') }}" class="field">
                <input name="licence_no" value="{{ old('licence_no') }}" placeholder="{{ __('Broker licence number (optional)') }}" class="field">
                <label class="flex min-h-11 items-center gap-2 text-sm"><input type="checkbox" name="is_broker" value="1" @checked(old('is_broker'))> {{ __('I am a broker listing islands for owners. We agree commission terms in writing before any sale.') }}</label>
                <textarea name="bio" rows="4" required minlength="30" placeholder="{{ __('Tell buyers about yourself and your experience') }}" class="field">{{ old('bio') }}</textarea>
                <label class="block text-sm font-semibold">{{ __('ID or business licence (PDF, JPG or PNG, max 10 MB)') }}<input type="file" name="id_document" required accept=".pdf,.jpg,.jpeg,.png" class="mt-1 w-full"></label>
                <p class="text-xs text-navy/70">{{ __('Your document is stored privately and only seen by our review team.') }}</p>
                <button class="btn-primary">{{ __('Submit application') }}</button>
            </form>
        @endguest
    </div>
</x-app-layout>
