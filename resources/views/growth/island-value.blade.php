<x-app-layout :title="__('What is my island worth?')" :description="__('A free price range for your private island, from what similar islands are asking, and how to list it.')">
    <div class="mx-auto max-w-2xl px-4 py-10"><h1 class="text-4xl font-bold">{{ __('What is my island worth?') }}</h1><div class="gold-rule mt-3"></div>
        @if ($errors->any())<div class="alert-error mt-4" role="alert">{{ $errors->first() }}</div>@endif
        @if (session()->has('estimate'))
            <div class="card mt-6 p-5" role="status">
                @if (session('estimate'))
                    <p class="font-semibold">{{ __('Similar islands are asking between :low and :high.', ['low' => \App\Support\Currency::format((float) session('estimate')['low'], 'USD'), 'high' => \App\Support\Currency::format((float) session('estimate')['high'], 'USD')]) }}</p>
                    <p class="mt-1 text-sm text-navy/70">{{ __('From :count listings on this site in the same country. Asking prices are not sale prices, and this is not a valuation: access, water, buildings and title change the price a lot.', ['count' => session('estimate')['count']]) }}</p>
                @else
                    <p class="font-semibold">{{ __('We do not have enough similar islands in that country to give a range yet.') }}</p>
                @endif
                <p class="mt-3 text-sm">{{ __('Thank you. We will email you within two working days with what buyers ask about islands like yours.') }}</p>
                <p class="mt-3"><a class="btn-primary" href="{{ route('how-to-list') }}">{{ __('List your island for free') }}</a></p>
            </div>
        @else
            <p class="mt-6">{{ __('Tell us about your island and see what similar islands are asking right now. Free, and no obligation to list.') }}</p>
        @endif
        <form method="POST" action="{{ route('island-value.request') }}" hx-boost="false" class="card mt-6 grid gap-3 p-5 sm:grid-cols-2">@csrf <x-honeypot />
            <x-field name="name" :label="__('Your name')" required maxlength="120" autocomplete="name" />
            <x-field name="email" :label="__('Your email')" type="email" required maxlength="160" autocomplete="email" />
            <label class="block text-sm font-medium">{{ __('Country') }}<select name="country_code" required class="field mt-1"><option value="">{{ __('Choose a country') }}</option>@foreach ($countries as $c)<option value="{{ $c->code }}" @selected(old('country_code') === $c->code)>{{ $c->name }}</option>@endforeach</select></label>
            <x-field name="area_ha" :label="__('Size in hectares')" type="number" min="0.01" step="0.01" required :value="old('area_ha')" />
            <label class="block text-sm font-medium">{{ __('Kind of island') }}<select name="island_type" class="field mt-1"><option value="">{{ __('Not sure') }}</option>@foreach ($types as $key => $label)<option value="{{ $key }}" @selected(old('island_type') === $key)>{{ __($label) }}</option>@endforeach</select></label>
            <x-field name="details" :label="__('Anything else (buildings, water, power, access)')" rows="3" maxlength="2000" wrap="sm:col-span-2" />
            <label class="flex items-start gap-2 text-sm sm:col-span-2"><input type="checkbox" name="consent" value="1" required class="mt-1"> <span>{{ __('You may email me about this island and about listing it.') }}</span></label>
            <div class="sm:col-span-2"><x-turnstile /><button class="btn-primary">{{ __('Show me the range') }}</button></div>
        </form>
    </div>
</x-app-layout>
