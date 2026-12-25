<x-app-layout :title="__('Private islands for investors')" :description="__('Islands for sale with rental prices, tools to estimate yield and total cost, and how buying through a company works.')">
    <div class="mx-auto max-w-5xl px-4 py-10"><h1 class="text-4xl font-bold">{{ __('Private islands for investors') }}</h1><div class="gold-rule mt-3"></div>
        <p class="mt-6 max-w-3xl">{{ __('Some buyers want an island that pays for itself: a holiday rental, a small resort or a long-term land investment. These tools help you compare islands on numbers, not photos.') }}</p>
        <div class="mt-8 grid gap-4 sm:grid-cols-3">
            <a href="{{ route('yield') }}" class="card block p-5"><p class="font-semibold">{{ __('Rental income estimate') }}</p><p class="mt-1 text-sm text-navy/70">{{ __('Nights, nightly price and costs, and what is left each year.') }}</p></a>
            <a href="{{ route('cost-calculator') }}" class="card block p-5"><p class="font-semibold">{{ __('Total cost of owning') }}</p><p class="mt-1 text-sm text-navy/70">{{ __('Transfer tax, lawyer, survey and running costs over five years.') }}</p></a>
            <a href="{{ route('market') }}" class="card block p-5"><p class="font-semibold">{{ __('Island market prices') }}</p><p class="mt-1 text-sm text-navy/70">{{ __('Asking prices by country, from the listings on this site.') }}</p></a>
        </div>
        <p class="mt-6 text-sm">{{ __('Islands in :count countries are listed here.', ['count' => $countries]) }} <a class="underline" href="{{ route('guides.index') }}">{{ __('Read the buying guides') }}</a> · <a class="underline" href="{{ route('wanted') }}">{{ __('Post what you are looking for, alone or as a group buy') }}</a></p>
        @if ($islands->isNotEmpty())<h2 class="mt-10 text-2xl font-semibold">{{ __('Islands for sale that also rent') }}</h2><div class="gold-rule my-3"></div>
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">@foreach ($islands as $island)<x-island-card :island="$island" />@endforeach</div>@endif
        <p class="mt-8 text-xs text-navy/70">{{ __('Figures are estimates from the listing and your own inputs, not a promise of income. Ask your own lawyer and tax adviser before you buy.') }}</p>
    </div>
</x-app-layout>
