<x-app-layout title="{{ __('Compare islands') }}">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6"><h1 class="text-4xl font-bold">{{ ($shared ?? false) ? 'Shared shortlist' : 'Compare islands' }}</h1><div class="gold-rule mt-3"></div>
        @if (! ($shared ?? false) && $islands->isNotEmpty())<form method="POST" action="{{ route('shortlist.store') }}" class="no-print mt-3 flex flex-wrap gap-2" hx-boost="false">@csrf @foreach ($shareSlugs as $s)<input type="hidden" name="i[]" value="{{ $s }}">@endforeach<button class="btn-ghost !py-2">{{ __('Get a link to share this comparison') }}</button><button type="button" class="btn-ghost !py-2" onclick="window.print()">{{ __('Print or save as PDF') }}</button></form>@endif
        @if ($shared ?? false)<button type="button" class="no-print btn-ghost mt-3 !py-2" onclick="window.print()">{{ __('Print or save as PDF') }}</button>@endif
        @if ($shared ?? false)<p class="mt-3 text-sm text-navy/70">{{ __('Someone shared these islands with you. Prices and availability can change: check the listing and have any title checked by an independent lawyer.') }}</p>@endif
        @if ($islands->isEmpty())<p class="mt-8">{{ __('Pick up to four islands with the Compare button on any card.') }}</p>
        @else
            <div class="mt-8 overflow-x-auto"><table class="w-full min-w-[40rem] text-left text-sm">
                <thead><tr><th class="p-3"></th>@foreach ($islands as $i)<th class="p-3"><a href="{{ route('islands.show', $i->slug) }}" class="font-display text-lg underline decoration-gold">{{ $i->getTranslation('title', 'en') }}</a></th>@endforeach</tr></thead>
                <tbody class="[&_tr]:border-t [&_tr]:border-navy/10 [&_td]:p-3 [&_th]:p-3">
                    @foreach ([
                        'Country' => fn ($i) => $i->country?->name, 'Listing' => fn ($i) => ucfirst($i->listing_type),
                        'Sale price' => fn ($i) => \App\Support\Currency::format($i->sale_price ? (float) $i->sale_price : null, $i->sale_currency),
                        'Per night' => fn ($i) => \App\Support\Currency::format($i->rent_price_night ? (float) $i->rent_price_night : null, $i->rent_currency),
                        'Area (ha)' => fn ($i) => $i->area_ha, 'Type' => fn ($i) => ucfirst((string) $i->island_type),
                        'Ownership' => fn ($i) => ucwords(str_replace('_', ' ', (string) $i->ownership_type)), 'Bedrooms' => fn ($i) => $i->bedrooms, 'Max guests' => fn ($i) => $i->max_guests,
                    ] as $label => $fn)<tr><th scope="row">{{ $label }}</th>@foreach ($islands as $i)<td>{{ $fn($i) ?: '—' }}</td>@endforeach</tr>@endforeach
                </tbody></table></div>
        @endif</div>
</x-app-layout>
