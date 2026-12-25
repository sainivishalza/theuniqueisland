<x-app-layout :title="__('Private islands for weddings, retreats and company trips')" :description="__('Rent a whole private island for a wedding, a retreat or a team trip: islands that sleep larger groups.')">
    <div class="mx-auto max-w-6xl px-4 py-10"><h1 class="text-4xl font-bold">{{ __('Private islands for weddings, retreats and company trips') }}</h1><div class="gold-rule mt-3"></div>
        <p class="mt-4 max-w-3xl">{{ __('A whole island for your group: a wedding with nobody else around, a yoga or wellness retreat, or a company trip. These islands sleep at least 12 people.') }}</p>
        <ul class="mt-4 list-disc space-y-1 ps-5 text-sm"><li>{{ __('Ask the host about catering, boats and staff for your dates.') }}</li><li>{{ __('Check how guests reach the island and what happens in bad weather.') }}</li><li>{{ __('Never pay a deposit outside the host\'s own booking terms; this site takes no payments.') }}</li></ul>
        <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">@forelse ($islands as $island)<x-island-card :island="$island" :level="2" />@empty<p class="text-sm text-navy/70">{{ __('No large group islands right now.') }} <a class="underline" href="{{ route('islands.rent') }}">{{ __('See all islands to rent') }}</a></p>@endforelse</div>
    </div>
</x-app-layout>
