<x-app-layout title="Contact">
    <div class="mx-auto max-w-3xl px-4 py-10"><h1 class="text-4xl font-bold">Contact</h1><div class="gold-rule mt-3"></div>
        <div class="mt-8 space-y-4"><p>Email <a class="underline" href="mailto:{{ app(\App\Settings\SiteSettings::class)->contact_email }}">{{ app(\App\Settings\SiteSettings::class)->contact_email }}</a>.</p></div>
        <section class="mt-10" aria-label="Call me back"><h2 class="text-2xl font-semibold">{{ __('Prefer to talk? We will call you.') }}</h2>
            @if (session('status'))<p class="mt-3 alert alert-success">{{ session('status') }}</p>@endif
            @if ($errors->any())<ul class="mt-3 alert alert-error">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>@endif
            <form method="POST" action="{{ route('callback.store') }}" class="mt-4 grid gap-3 sm:grid-cols-2" hx-boost="false">@csrf <x-honeypot />
                <input name="name" required maxlength="120" placeholder="Your name" class="field"><input name="phone" required maxlength="40" placeholder="Phone number with country code" class="field" autocomplete="tel">
                <input name="email" type="email" required maxlength="160" placeholder="Email" class="field"><select name="topic" required class="field" aria-label="Topic" x-data x-init="const t = new URLSearchParams(location.search).get('topic'); if (t && [...$el.options].some(o => o.value === t)) $el.value = t">@foreach (\App\Models\CallbackRequest::TOPICS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
                <label class="text-sm sm:col-span-2">{{ __('Pick a time (optional)') }}<select name="slot" class="field mt-1 w-full"><option value="">{{ __('Any time') }}</option>@foreach (\App\Support\Slots::open() as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></label><textarea name="message" rows="3" maxlength="1000" placeholder="Anything we should know (optional)" class="field sm:col-span-2"></textarea>
                <div class="sm:col-span-2"><x-turnstile /><button class="btn-primary">Request a call</button><p class="mt-2 text-xs text-navy/70">{{ __('We use your number only to call you about this request.') }}</p></div></form></section></div>
</x-app-layout>
