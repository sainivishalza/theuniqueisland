<x-app-layout :title="__('Saved islands')">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6">
        <h1 class="text-4xl font-bold">{{ __('Saved islands') }}</h1><div class="gold-rule mt-3"></div>
        @if (session('status'))<p class="mt-4 alert alert-success">{{ session('status') }}</p>@endif
        @if ($islands->isEmpty())
            <p class="mt-6">{{ __('Nothing saved yet. Press the heart on an island to keep it here.') }}</p>
            <p class="mt-4"><a class="btn-primary" href="{{ route('islands.buy') }}">{{ __('See islands for sale') }}</a></p>
        @else
            <p class="mt-3 text-navy/70">{{ __('Saved in this browser only. Sign in to keep them on every device.') }} <a class="underline" href="{{ route('login') }}">{{ __('Log in') }}</a></p>
            <x-verify-note class="mt-6" />
            <div class="mt-6 grid gap-6 sm:grid-cols-2 xl:grid-cols-3">@foreach ($islands as $island)<x-island-card :island="$island" :level="2" />@endforeach</div>
            <x-email-islands :slugs="$islands->pluck('slug')->all()" class="mt-10" />
        @endif
    </div>
</x-app-layout>
