<x-app-layout :title="__('Show our islands on your website')" :description="__('Add every island listed on The Unique Island to your own website with one line of code.')">
    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
        <p class="text-xs uppercase tracking-[0.25em] text-gold">{{ __('Partner websites') }}</p>
        <h1 class="mt-2 text-3xl sm:text-4xl">{{ __('Show our islands on your website') }}</h1><div class="gold-rule mt-4"></div>
        <p class="mt-4 text-navy/70">{{ __('Add every island listed on The Unique Island to your own website with one line of code. Buyers who come from your site are marked as yours, and we tell you how many enquiries you sent.') }} {{ __('Islands listed now:') }} {{ number_format($islands) }}.</p>
        <h2 class="mt-8 text-2xl">{{ __('How it works') }}</h2>
        <ol class="mt-3 list-decimal space-y-2 ps-6">
            <li>{{ __('Apply below. We check every website before it goes live.') }}</li>
            <li>{{ __('We email you one line of code. Paste it where you want the islands to appear.') }}</li>
            <li>{{ __('Your visitors browse and search our islands on your page. When they ask about an island, our team and the seller answer them.') }}</li>
        </ol>
        <p class="mt-4 text-sm">{{ __('For developers: our API gives the same listings as data.') }} <a class="underline" href="{{ url('/docs/api') }}">{{ __('Read the API guide') }}</a></p>
        @if (session('status'))<p class="mt-6 rounded-lg bg-sand p-4 font-semibold" role="status">{{ session('status') }}</p>@endif
        <h2 class="mt-10 text-2xl">{{ __('Apply') }}</h2>
        <form method="POST" action="{{ route('partners.apply') }}" class="mt-4 grid gap-4 sm:grid-cols-2" hx-boost="false">@csrf <x-honeypot />
            <x-field name="site_name" :label="__('Website name')" required maxlength="120" />
            <x-field name="website" :label="__('Website address')" type="url" required maxlength="255" placeholder="https://" />
            <x-field name="contact_name" :label="__('Your name')" required maxlength="120" autocomplete="name" />
            <x-field name="contact_email" :label="__('Your email')" type="email" required maxlength="160" autocomplete="email" />
            <x-field name="about" :label="__('Who visits your website, and how do you bring buyers?')" rows="4" required minlength="20" maxlength="1500" wrap="sm:col-span-2" />
            <div class="sm:col-span-2"><x-turnstile /><button class="btn-primary">{{ __('Apply') }}</button></div>
        </form>
    </div>
</x-app-layout>
