<x-app-layout :title="__('New islands on WhatsApp')" :description="__('Get new private islands for sale on WhatsApp, once a week. Reply STOP to end it.')">
    <div class="mx-auto max-w-xl px-4 py-10"><h1 class="text-3xl font-bold">{{ __('New islands on WhatsApp') }}</h1><div class="gold-rule mt-3"></div>
        @if (session('status'))<p class="alert-success mt-4" role="status">{{ session('status') }}</p>@endif
        @if ($errors->any())<div class="alert-error mt-4" role="alert">{{ $errors->first() }}</div>@endif
        <p class="mt-4">{{ __('Once a week we send the new islands to your WhatsApp. Reply STOP at any time to end it.') }}</p>
        <form method="POST" action="{{ route('whatsapp-alerts.join') }}" hx-boost="false" class="card mt-6 grid gap-3 p-5">@csrf <x-honeypot />
            <x-field name="phone" :label="__('Your WhatsApp number with country code')" type="tel" required maxlength="20" autocomplete="tel" placeholder="+91 98765 43210" />
            <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="consent" value="1" required class="mt-1"> <span>{{ __('Send me new islands on WhatsApp once a week. I can reply STOP to end it.') }}</span></label>
            <div><x-turnstile /><button class="btn-primary">{{ __('Send me new islands') }}</button></div>
        </form>
    </div>
</x-app-layout>
