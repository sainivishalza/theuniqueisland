<x-app-layout :title="__('Plan a viewing trip')" :description="__('What to plan before you visit an island for sale: travel, the viewing day and what to check on the island.')">
    <div class="mx-auto max-w-3xl px-4 py-10"><h1 class="text-4xl font-bold">{{ __('Plan a viewing trip') }}</h1><div class="gold-rule mt-3"></div>
        @if ($island)
            <div class="card mt-6 p-5"><p class="font-semibold"><a class="underline" href="{{ route('islands.show', $island->slug) }}">{{ $island->name }}</a>@if ($island->country), {{ $island->country->name }}@endif</p>
                <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                    @if ($island->nearest_airport)<div><dt class="font-semibold">{{ __('Nearest airport') }}</dt><dd>{{ $island->nearest_airport }}@if ($island->airport_distance_km), {{ rtrim(rtrim(number_format((float) $island->airport_distance_km, 1), '0'), '.') }} km @endif @if ($island->airport_minutes)({{ __('about :minutes minutes', ['minutes' => $island->airport_minutes]) }})@endif</dd></div>@endif
                    @if ($island->boat_access)<div><dt class="font-semibold">{{ __('Getting there') }}</dt><dd>{{ $island->boat_access }}</dd></div>@endif
                    @if ($island->nearest_city)<div><dt class="font-semibold">{{ __('Nearest city') }}</dt><dd>{{ $island->nearest_city }}</dd></div>@endif
                    @if ($island->climate)<div><dt class="font-semibold">{{ __('Climate') }}</dt><dd>{{ $island->climate }}</dd></div>@endif
                </dl>
                <p class="mt-4"><a class="btn-primary" href="{{ route('islands.show', $island->slug) }}#viewing">{{ __('Book a viewing time') }}</a></p></div>
        @endif
        @php($steps = [
            __('Before you book travel') => [__('Book a video call first, so you only travel for islands you like.'), __('Ask the seller or broker who meets you, and how you reach the island from the airport.'), __('Check the weather season and the sea conditions for your dates.'), __('Ask for the title document and survey, so your lawyer can start checking before you go.')],
            __('On the viewing day') => [__('Walk the boundaries and look at the shore, the landing place and any buildings.'), __('Ask where fresh water and power come from, and see them working.'), __('Test the phone and internet signal in several places.'), __('Take photos and notes for your lawyer and builder.')],
            __('After the visit') => [__('Talk to neighbours, boat operators or the local office about access and building rules.'), __('Send your questions to your lawyer before you make an offer.'), __('Never pay a deposit on the spot; pay only through your own lawyer.')],
        ])
        <div class="mt-8 space-y-8">@foreach ($steps as $heading => $points)<section><h2 class="text-2xl font-semibold">{{ $heading }}</h2>
            <ul class="mt-3 list-disc space-y-2 ps-5 text-sm">@foreach ($points as $point)<li>{{ $point }}</li>@endforeach</ul></section>@endforeach</div>
        <p class="mt-8 text-sm"><a class="underline" href="{{ route('due-diligence', $island ? ['island' => $island->slug] : []) }}">{{ __('Open the due diligence checklist') }}</a></p>
    </div>
</x-app-layout>
