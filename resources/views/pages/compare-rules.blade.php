<x-app-layout description="Compare the rules for buying a private island in two countries, side by side." :title="__('Compare buying rules')">
    <div class="mx-auto max-w-4xl px-4 py-12">
        <h1 class="text-3xl font-bold">{{ __('Compare buying rules') }}</h1>
        <form method="get" class="mt-6 flex flex-wrap items-end gap-3" hx-boost="false">
            @foreach (['a' => __('First country'), 'b' => __('Second country')] as $key => $label)
                <label class="text-sm font-medium">{{ $label }}<select name="{{ $key }}" class="field mt-1 block">@foreach ($guides as $code => $g)<option value="{{ $code }}" @selected(($key === 'a' ? $a : $b)?->country_code === $code)>{{ $g->country?->name }}</option>@endforeach</select></label>
            @endforeach
            <button class="btn-primary">{{ __('Compare') }}</button>
        </form>
        @if ($guides->isEmpty())
            <p class="mt-8">{{ __('No country guides have been checked yet.') }}</p>
        @elseif ($a && $b)
            <div class="mt-8 grid gap-6 sm:grid-cols-2">
                @foreach ([$a, $b] as $g)
                    <section class="rounded-2xl bg-sand p-5 text-sm"><h2 class="text-xl font-semibold">{{ $g->country?->name }}</h2>
                        <dl class="mt-3 space-y-3">
                            <div><dt class="font-semibold">{{ __('Can foreigners own') }}</dt><dd>{{ $g->foreign_ownership ?: __('Not stated') }}</dd></div>
                            <div><dt class="font-semibold">{{ __('Company route') }}</dt><dd>{{ $g->company_route ?: __('Not stated') }}</dd></div>
                            <div><dt class="font-semibold">{{ __('Visa') }}</dt><dd>{{ $g->visa_note ?: __('Not stated') }}</dd></div>
                            <div><dt class="font-semibold">{{ __('Legal fees') }}</dt><dd>{{ $g->legal_fee_percent !== null ? (float) $g->legal_fee_percent.'%' : __('Not stated') }}</dd></div>
                            <div><dt class="font-semibold">{{ __('Transfer tax') }}</dt><dd>{{ $g->transfer_tax_percent !== null ? (float) $g->transfer_tax_percent.'%' : __('Not stated') }}</dd></div>
                        </dl>
                        <p class="mt-4 text-xs">{{ __('Checked by :name on :date', ['name' => $g->checkedBy?->name, 'date' => $g->checked_on?->translatedFormat('j M Y')]) }}</p></section>
                @endforeach
            </div>
            <p class="mt-6 text-xs text-navy/70">{{ __('General information only, not legal or tax advice. Your own lawyer confirms the rules for each purchase.') }}</p>
        @endif
    </div>
</x-app-layout>
