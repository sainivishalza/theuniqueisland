<x-app-layout title="{{ __('Review and submit') }}">
    <div class="mx-auto max-w-3xl px-4 py-10">
        <p class="text-sm"><a class="-my-3 inline-block py-3 underline" href="{{ route('host.dashboard') }}">{{ __('Dashboard') }}</a> / {{ $island->getTranslation('title', 'en') }}</p>
        <ol class="mt-4 flex flex-wrap gap-2 text-xs">@foreach ($steps as $n => $label)<li><a href="{{ route('host.islands.wizard', [$island, $n]) }}" class="inline-flex min-h-11 items-center rounded-full px-4 {{ $n === $step ? 'bg-navy text-white' : 'bg-sand' }}">{{ $n }}. {{ $label }}</a></li>@endforeach</ol>
        <h1 class="mt-6 text-3xl font-bold">{{ __('Review and submit') }}</h1><div class="gold-rule mt-3"></div>
        @if ($errors->has('submit'))<ul class="mt-4 alert alert-error">@foreach ($errors->get('submit') as $e)@foreach ((array) $e as $m)<li>{{ $m }}</li>@endforeach @endforeach</ul>@endif
        @if ($problems)<ul class="mt-4 rounded-xl bg-gold/10 p-4 text-sm">@foreach ($problems as $p)<li>• {{ $p }}</li>@endforeach</ul>@endif
        <dl class="mt-6 grid grid-cols-2 gap-3 rounded-2xl bg-sand p-5 text-sm">
            @foreach ([__('Title') => $island->getTranslation('title', 'en'), __('Type') => ucfirst($island->listing_type), __('Country') => $island->country?->name, __('Area') => $island->area_ha ? $island->area_ha.' ha' : null, __('Ownership') => ucwords(str_replace('_', ' ', (string) $island->ownership_type)), __('Photos') => $island->getMedia('photos')->count(), __('Sale price') => $island->sale_price ? $island->sale_currency.' '.number_format((float) $island->sale_price) : null, __('Per night') => $island->rent_price_night ? $island->rent_currency.' '.number_format((float) $island->rent_price_night) : null] as $k => $v)
                @if ($v !== null && $v !== '')<div><dt class="text-xs uppercase text-navy/70">{{ $k }}</dt><dd class="font-semibold">{{ $v }}</dd></div>@endif @endforeach
        </dl>
        <form method="POST" action="{{ route('host.islands.submit', $island) }}" class="mt-6 space-y-3" hx-boost="false">@csrf
            <div class="rounded-2xl border border-gold/50 bg-gold/10 p-5 text-sm"><p class="font-semibold">{{ __('Before you submit') }}</p>
                <ul class="mt-2 list-disc pl-5"><li>{{ __('Your ownership documents are real and you are entitled to sell or rent this island.') }}</li><li>{{ __('You will never ask a buyer for a deposit before they have verified your title.') }}</li><li>{{ __('Photos are yours or you have the right to use them.') }}</li></ul></div>
            <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="confirm_ownership" value="1" required class="mt-1"> {{ __('I confirm I am entitled to list this island and the details are accurate.') }}</label>
            <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="confirm_no_deposit" value="1" required class="mt-1"> {{ __('I will not request payments or deposits before the buyer has verified title.') }}</label>
            <button class="btn-primary" @disabled($problems)>{{ __('Submit for review') }}</button></form>
    </div>
</x-app-layout>
