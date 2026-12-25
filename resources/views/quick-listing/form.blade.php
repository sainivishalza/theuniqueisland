<x-app-layout :title="__('List your island')">
    <div class="mx-auto max-w-2xl px-4 py-10 sm:px-6">
        <h1 class="text-3xl sm:text-4xl">{{ __('List your island') }}</h1><div class="gold-rule mt-4"></div>
        <p class="mt-4 text-navy/70">{{ __('It takes about two minutes. Listing is free, and we check every island before it appears on the site.') }}</p>
        @if (session('status'))<p class="mt-6 rounded-lg bg-sand p-4 font-semibold" role="status">{{ session('status') }}@if (session('dashboard')) {{ __('We also emailed you a link to set a password for your broker dashboard, where you can see the views and enquiries for each listing.') }}@endif</p>@endif
        @if ($listed > 0)<p class="mt-4 text-sm">{{ __('Islands you have sent so far:') }} {{ $listed }}. {{ __('You can add another below.') }}</p>@endif
        <form method="POST" action="{{ $action }}" class="mt-6 rounded-2xl bg-sand p-4" hx-boost="false">@csrf
            <x-field name="draft_link" type="url" :label="__('Have a page for this island on your website? Paste the link and we fill in the form.')" required maxlength="500" />
            <button class="btn-ghost mt-2">{{ __('Fill the form from my page') }}</button>
        </form>
        <form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="mt-8 grid gap-4 sm:grid-cols-2" hx-boost="false">
            @csrf
            <x-field name="island_name" :label="__('Island name')" required maxlength="120" wrap="sm:col-span-2" />
            <label class="block text-sm font-medium">{{ __('Buy or rent') }}<select name="listing_type" class="field mt-1"><option value="sale">{{ __('For sale') }}</option><option value="rent" @selected(old('listing_type') === 'rent')>{{ __('For rent (price per night)') }}</option></select></label>
            <label class="block text-sm font-medium">{{ __('Country') }}<select name="country_code" class="field mt-1" required><option value="">{{ __('Choose a country') }}</option>@foreach ($countries as $code => $name)<option value="{{ $code }}" @selected(old('country_code', $lead->country_code) === $code)>{{ $name }}</option>@endforeach</select></label>
            <x-field name="price" :label="__('Price')" type="number" min="1" step="any" required />
            <label class="block text-sm font-medium">{{ __('Currency') }}<select name="currency" class="field mt-1">@foreach (\App\Support\Currency::SUPPORTED as $code)<option @selected(old('currency') === $code)>{{ $code }}</option>@endforeach</select></label>
            <x-field name="region" :label="__('Region or nearest town (optional)')" maxlength="120" />
            <x-field name="area_ha" :label="__('Size in hectares (optional)')" type="number" min="0" step="0.1" />
            <x-field name="description" :label="__('Describe the island')" rows="5" required minlength="30" maxlength="3000" wrap="sm:col-span-2" />
            <div class="sm:col-span-2"><label class="mb-1 block text-sm font-medium" for="photos">{{ __('Photos (1 to 6)') }}</label>
                <input id="photos" name="photos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple required class="field">
                @error('photos')<p class="mt-1 text-sm text-danger">{{ $message }}</p>@enderror @error('photos.*')<p class="mt-1 text-sm text-danger">{{ $message }}</p>@enderror</div>
            <x-field name="contact_name" :label="__('Your name')" required maxlength="120" autocomplete="name" />
            <x-field name="contact_email" :label="__('Your email')" type="email" required maxlength="160" autocomplete="email" :value="$lead->email" />
            <x-field name="phone" :label="__('Phone (optional)')" maxlength="40" autocomplete="tel" />
            <label class="flex items-start gap-2 text-sm sm:col-span-2"><input type="checkbox" name="rights" value="1" required class="mt-1"> <span>{{ __('I am allowed to offer this island and to share these photos, and The Unique Island may show them.') }}</span></label>
            @error('rights')<p class="text-sm text-danger sm:col-span-2">{{ $message }}</p>@enderror
            <x-button type="submit" class="justify-self-start">{{ __('Send my island') }}</x-button>
        </form>
    </div>
</x-app-layout>
