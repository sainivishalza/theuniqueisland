<x-app-layout :title="($versus ?? null) ?: __('Compare islands')" :description="($versus ?? null) ? __('Compare :pair side by side: price, size, location, access and ownership.', ['pair' => $versus]) : null">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6"><h1 class="text-4xl font-bold">{{ ($versus ?? null) ?: (($shared ?? false) ? __('Shared shortlist') : __('Compare islands')) }}</h1><button type="button" class="btn-ghost mt-3 print:hidden" onclick="window.print()">{{ __('Save as PDF') }}</button><div class="gold-rule mt-3"></div>
        @if (! ($shared ?? false) && $islands->isNotEmpty())<form method="POST" action="{{ route('shortlist.store') }}" class="no-print mt-3 flex flex-wrap gap-2" hx-boost="false">@csrf @foreach ($shareSlugs as $s)<input type="hidden" name="i[]" value="{{ $s }}">@endforeach<button class="btn-ghost !py-2">{{ __('Get a link to share this comparison') }}</button><button type="button" class="btn-ghost !py-2" onclick="window.print()">{{ __('Print or save as PDF') }}</button></form>@endif
        @if ($shared ?? false)<button type="button" class="no-print btn-ghost mt-3 !py-2" onclick="window.print()">{{ __('Print or save as PDF') }}</button>@endif
        @if ($shared ?? false)<p class="mt-3 text-sm text-navy/70">{{ __('Someone shared these islands with you. Prices and availability can change: check the listing and have any title checked by an independent lawyer.') }}</p>@endif
        @if ($islands->isEmpty())<p class="mt-8">{{ __('Pick up to four islands with the Compare button on any card.') }}</p>
        @else
            @php
                $usd = fn ($amount, $cur) => $amount && $cur ? \App\Support\Currency::convert((float) $amount, $cur, 'USD') : null;
                $measures = [
                    'Sale price' => [fn ($i) => $usd($i->sale_price, $i->sale_currency), 'min'],
                    'Per night' => [fn ($i) => $usd($i->rent_price_night, $i->rent_currency), 'min'],
                    'Area (ha)' => [fn ($i) => $i->area_ha ? (float) $i->area_ha : null, 'max'],
                    'Price per hectare' => [fn ($i) => $usd($i->pricePerHectare(), $i->sale_currency), 'min'],
                    'Nearest airport' => [fn ($i) => $i->airport_distance_km ? (float) $i->airport_distance_km : null, 'min'],
                ];
                $rows = [
                        'Country' => fn ($i) => $i->country?->name, 'Listing' => fn ($i) => ucfirst($i->listing_type),
                        'Sale price' => fn ($i) => \App\Support\Currency::format($i->sale_price ? (float) $i->sale_price : null, $i->sale_currency),
                        'Per night' => fn ($i) => \App\Support\Currency::format($i->rent_price_night ? (float) $i->rent_price_night : null, $i->rent_currency),
                        'Area (ha)' => fn ($i) => $i->area_ha, 'Price per hectare' => fn ($i) => \App\Support\Currency::format($i->pricePerHectare(), $i->sale_currency), 'Type' => fn ($i) => ucfirst((string) $i->island_type),
                        'Ownership' => fn ($i) => \App\Support\IslandVocab::OWNERSHIP_NOTES[$i->ownership_type][0] ?? null,
                        'What to watch' => fn ($i) => \App\Support\IslandVocab::OWNERSHIP_NOTES[$i->ownership_type][1] ?? null,
                        'Verification' => fn ($i) => $i->is_verified ? 'Verified listing' : ($i->verification ? 'Partly checked' : 'Not yet verified'),
                        'Site visited' => fn ($i) => $i->site_visited_on?->format('M Y'),
                        'Nearest airport' => fn ($i) => $i->nearest_airport ? $i->nearest_airport.($i->airport_distance_km ? ', '.(float) $i->airport_distance_km.' km' : '') : null,
                        'Virtual views' => fn ($i) => implode(', ', array_filter([$i->has_panoramas ? '360 photos' : null, $i->video_url ? 'Video' : null, $i->has_model ? '3D model' : null])), 'Bedrooms' => fn ($i) => $i->bedrooms, 'Max guests' => fn ($i) => $i->max_guests,
                    ];
                $bestRows = [];
                foreach ($measures as $label => [$value, $dir]) {
                    $values = $islands->mapWithKeys(fn ($i) => [$i->id => $value($i)])->filter();
                    if ($values->count() > 1 && $values->unique()->count() > 1) {
                        $target = $dir === 'min' ? $values->min() : $values->max();
                        $bestRows[$label] = $values->filter(fn ($v) => $v == $target)->keys()->all();
                    }
                }
            @endphp
            <div class="mt-8 hidden overflow-x-auto md:block"><table class="w-full min-w-[40rem] text-left text-sm">
                <thead><tr><th class="p-3"></th>@foreach ($islands as $i)<th class="min-w-48 p-3 align-top"><x-island-media :island="$i" class="mb-2 aspect-[4/3] w-full rounded-xl object-cover" /><a href="{{ route('islands.show', $i->slug) }}" class="font-display text-lg underline decoration-gold">{{ $i->getTranslation('title', 'en') }}</a>@if ($i->sale_price)<p class="mt-1 text-sm font-normal text-navy/70">{{ \App\Support\Currency::format((float) $i->sale_price, $i->sale_currency) }}</p>@endif</th>@endforeach</tr></thead>
                <tbody class="[&_tr]:border-t [&_tr]:border-navy/10 [&_td]:p-3 [&_th]:p-3">
                    @foreach ($rows as $label => $fn)<tr><th scope="row" class="sticky start-0 bg-white">{{ __($label) }}</th>@foreach ($islands as $i)<td class="{{ in_array($i->id, $bestRows[$label] ?? []) ? 'bg-success-surface font-semibold text-success' : '' }}">{{ ($v = $fn($i)) ? __((string) $v) : '—' }}{!! in_array($i->id, $bestRows[$label] ?? []) ? '<span class="ms-2 rounded-full bg-success px-2 py-0.5 text-xs font-semibold text-white">'.e(__('Best')).'</span>' : '' !!}</td>@endforeach</tr>@endforeach
                <tr><th scope="row">{{ __('Trust pages') }}</th>@foreach ($islands as $i)<td><a class="underline" href="{{ route('islands.passport', $i->slug) }}">Passport</a> · <a class="underline" href="{{ route('due-diligence', ['island' => $i->slug]) }}">Checklist</a></td>@endforeach</tr>
                </tbody></table></div>
            <div class="mt-6 space-y-6 md:hidden">
                @foreach ($islands as $i)
                    <article class="card"><x-island-media :island="$i" class="aspect-[4/3] w-full object-cover" />
                        <div class="p-4"><a href="{{ route('islands.show', $i->slug) }}" class="inline-flex min-h-11 items-center font-display text-xl underline decoration-gold">{{ $i->getTranslation('title', 'en') }}</a>
                            <dl class="mt-3 divide-y divide-navy/10 text-sm">
                                @foreach ($rows as $label => $fn)
                                    <div class="grid grid-cols-2 gap-3 py-2 {{ in_array($i->id, $bestRows[$label] ?? []) ? 'bg-success-surface px-2 font-semibold text-success' : '' }}"><dt class="text-navy/70">{{ __($label) }}</dt><dd>{{ ($v = $fn($i)) ? __((string) $v) : '—' }}{!! in_array($i->id, $bestRows[$label] ?? []) ? '<span class="ms-2 rounded-full bg-success px-2 py-0.5 text-xs font-semibold text-white">'.e(__('Best')).'</span>' : '' !!}</dd></div>
                                @endforeach
                            </dl>
                            <p class="mt-2 flex flex-wrap gap-x-6 text-sm"><a class="inline-flex min-h-11 items-center underline" href="{{ route('islands.passport', $i->slug) }}">{{ __('Passport') }}</a><a class="inline-flex min-h-11 items-center underline" href="{{ route('due-diligence', ['island' => $i->slug]) }}">{{ __('Checklist') }}</a></p></div></article>
                @endforeach
            </div>
            <p class="mt-4 text-xs text-navy/70">{{ __('A dash means the listing does not say. Ask the host and check with your own lawyer.') }}</p>
            @if ($shared ?? false)
                <section class="mt-10" aria-label="Next steps"><h2 class="text-2xl">Next steps</h2>
                    <ul class="mt-3 space-y-2 text-sm">@foreach ($islands as $i)<li class="card flex flex-wrap items-center justify-between gap-3 p-4"><span class="font-semibold">{{ $i->getTranslation('title', 'en') }}</span>
                        <span class="flex flex-wrap gap-4"><a class="underline" href="{{ route('cost-calculator', array_filter(['price' => (int) $i->sale_price])) }}">Estimate buying costs</a><a class="underline" href="{{ route('islands.passport', $i->slug) }}">Ownership passport</a><a class="underline" href="{{ route('islands.show', $i->slug) }}#enquire">Ask the host</a></span></li>@endforeach</ul>
                    <ol class="mt-4 list-decimal space-y-1 pl-5 text-sm"><li>Read each passport and note what has not been checked.</li><li>Work through the <a class="underline" href="{{ route('due-diligence') }}">buyer checklist</a> with your own lawyer.</li><li>Ask the hosts your questions, then arrange a visit.</li><li>Pay nothing before the title is verified.</li></ol></section>
            @endif
        @endif</div>
</x-app-layout>
