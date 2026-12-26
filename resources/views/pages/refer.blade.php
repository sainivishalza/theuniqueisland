<x-app-layout :title="__('Send us a buyer')" :description="__('For wealth advisors, lawyers and travel agents whose clients are looking for a private island.')">
    <div class="mx-auto max-w-3xl px-4 py-10">
        <h1 class="text-4xl font-bold">{{ __('Send us a buyer') }}</h1><div class="gold-rule mt-3"></div>
        <p class="mt-4">{{ __('For wealth advisors, lawyers and travel agents whose clients are looking for a private island.') }}</p>
        <ol class="mt-6 list-decimal space-y-3 ps-5">
            <li>{{ __('Write to us before you introduce your client, so the introduction is on record.') }}</li>
            <li>{{ __('We agree the terms with you in writing.') }}</li>
            <li>{{ __('If your client completes a purchase through us, we share our commission on those terms.') }}</li>
        </ol>
        <p class="mt-6 text-sm text-navy/70">{{ __('There is no fee to take part, and nothing is owed if no sale happens.') }}</p>
        <p class="mt-6"><a class="btn-primary" href="{{ url('/contact') }}">{{ __('Contact us') }}</a></p>
    </div>
</x-app-layout>
