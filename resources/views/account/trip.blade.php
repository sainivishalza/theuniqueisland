<x-panel :title="__('Trip sheet')">
    <div class="panel-page max-w-3xl"><h1 class="text-4xl font-bold">{{ __('Trip sheet') }}</h1><div class="gold-rule mt-3"></div>
        <p class="mt-4 text-lg font-semibold">{{ $island->getTranslation('title', app()->getLocale()) }}, {{ $island->country?->name }}</p>
        <p class="text-sm text-navy/70">{{ __('This is your request, not a confirmed booking. Confirm everything with the host before you travel.') }}</p>
        <ol class="mt-6 space-y-2">@foreach (\Carbon\CarbonPeriod::create($enquiry->check_in, $enquiry->check_out->min($enquiry->check_in->copy()->addDays(60))) as $day)<li class="card flex justify-between gap-3 p-3 text-sm"><span class="font-semibold">{{ $day->translatedFormat('D j M Y') }}</span><span>{{ $day->isSameDay($enquiry->check_in) ? __('Arrival') : ($day->isSameDay($enquiry->check_out) ? __('Departure') : __('On the island')) }}</span></li>@endforeach</ol>
        @if ($island->boat_access || $island->nearest_airport)<h2 class="mt-8 text-2xl">{{ __('How you get there') }}</h2><p class="mt-2 text-sm">{{ implode(' · ', array_filter([$island->nearest_airport, $island->boat_access])) }}</p>@endif
        @if ($island->guest_info)<h2 class="mt-8 text-2xl">{{ __('Before you go') }}</h2><p class="mt-2 whitespace-pre-line text-sm">{{ $island->guest_info }}</p>@endif
        <h2 class="mt-8 text-2xl">{{ __('Your message to the host') }}</h2><p class="mt-2 whitespace-pre-line text-sm">{{ $enquiry->message }}</p>
        <button type="button" class="no-print btn-primary mt-6" onclick="window.print()">{{ __('Print or save as PDF') }}</button></div>
</x-panel>
