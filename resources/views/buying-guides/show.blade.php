<x-app-layout :title="__('Buying an island in :country', ['country' => $country])">
    <section class="mx-auto max-w-3xl px-4 py-12">
        <p class="text-xs uppercase tracking-[0.25em] text-gold">{{ __('Buying guide') }}</p>
        <h1 class="mt-2 font-display text-3xl">{{ __('Buying an island in :country', ['country' => $country]) }}</h1>
        <p class="mt-4 alert alert-success">{{ __('Checked by :firm on :date. Approved by our team on :approved.', ['firm' => $guide->checkedBy?->name, 'date' => $guide->checked_on?->toFormattedDateString(), 'approved' => $guide->approved_at->toFormattedDateString()]) }}</p>
        <h2 class="mt-8 font-display text-xl">{{ __('Can foreigners own land there?') }}</h2>
        <p class="mt-2 whitespace-pre-line">{{ $guide->foreign_ownership }}</p>
        @if ($guide->company_route)
            <h2 class="mt-8 font-display text-xl">{{ __('Buying through a company') }}</h2>
            <p class="mt-2 whitespace-pre-line">{{ $guide->company_route }}</p>
        @endif
        <h2 class="mt-8 font-display text-xl">{{ __('Visas and residency') }}</h2>
        <p class="mt-2 whitespace-pre-line">{{ $guide->visa_note ?: __('Buying property usually does not give a visa or residency.') }}</p>
        <p class="mt-8 text-sm text-navy/70">{{ __('This is general information, not legal advice. Rules change: a partner firm confirms what applies to your deal, and you choose and check your own lawyer.') }}</p>
        @if ($firms->isNotEmpty())
            <h2 class="mt-8 font-display text-xl">{{ __('Partner firms for this country') }}</h2>
            <ul class="mt-2 space-y-2">@foreach ($firms as $firm)
                <li class="card p-4"><strong>{{ $firm->name }}</strong><span class="text-sm text-navy/70"> · {{ collect($firm->serviceList() ?: ['property'])->map(fn ($s) => __(\App\Models\Provider::SERVICES[$s]))->implode(', ') }}</span></li>
            @endforeach</ul>
            <p class="mt-2 text-sm text-navy/70">{{ __('These firms are independent. Listed in name order.') }}</p>
        @endif
    </section>
</x-app-layout>
