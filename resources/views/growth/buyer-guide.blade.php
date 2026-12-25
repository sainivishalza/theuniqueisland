<x-app-layout :title="__('How to buy a private island')" :description="__('A free guide to buying a private island: choosing one, checking the seller and the title, making an offer and closing safely.')">
    <div class="mx-auto max-w-3xl px-4 py-10"><h1 class="text-4xl font-bold">{{ __('How to buy a private island') }}</h1><div class="gold-rule mt-3"></div>
        @if (session('status'))<p class="alert-success mt-4" role="status">{{ session('status') }}</p>@endif
        @if ($errors->any())<div class="alert-error mt-4" role="alert">{{ $errors->first() }}</div>@endif
        @if (session('buyer_guide'))
            <p class="mt-6"><a href="{{ route('buyer-guide.download') }}" class="btn-primary">{{ __('Download the guide (PDF)') }}</a></p>
        @else
            <div class="card mt-6 p-5"><p class="font-semibold">{{ __('Get the free guide as a PDF') }}</p><p class="mt-1 text-sm text-navy/70">{{ __('Enter your email to download it. We will also ask you to confirm island alerts; you can unsubscribe at any time.') }}</p>
                <form method="POST" action="{{ route('buyer-guide.request') }}" hx-boost="false" class="mt-3 grid gap-3 sm:grid-cols-[1fr_auto] sm:items-end">@csrf <x-honeypot />
                    <x-field name="email" :label="__('Your email')" type="email" required maxlength="190" autocomplete="email" />
                    <div><x-turnstile /><button class="btn-primary">{{ __('Send me the guide') }}</button></div>
                </form></div>
        @endif
        <div class="mt-8 space-y-8">@foreach ($sections as $heading => $points)<section><h2 class="text-2xl font-semibold">{{ __($heading) }}</h2>
            <ul class="mt-3 list-disc space-y-2 ps-5 text-sm">@foreach ($points as $point)<li>{{ __($point) }}</li>@endforeach</ul></section>@endforeach</div>
        <p class="mt-8 text-sm text-navy/70">{{ __('General information only, not legal or tax advice. Your own lawyer confirms the rules for each purchase.') }} <a class="underline" href="{{ route('due-diligence') }}">{{ __('Open the due diligence checklist') }}</a></p>
    </div>
</x-app-layout>
