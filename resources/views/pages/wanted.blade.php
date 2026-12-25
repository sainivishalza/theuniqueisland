<x-app-layout title="{{ __('Island wanted') }}" description="What buyers and renters are looking for. Owners and brokers can reply.">
    <div class="mx-auto max-w-4xl px-4 py-10 sm:px-6"><h1 class="text-3xl sm:text-4xl">{{ __('Island wanted') }}</h1>
        <p class="mt-2 text-sm text-navy/70">{{ __('Buyers and renters say what they are looking for. Approved hosts and brokers can reply by email.') }}</p>
        @if (session('status'))<p class="alert-success mt-4" role="status">{{ session('status') }}</p>@endif
        @if ($errors->any())<div class="alert-error mt-4" role="alert">{{ $errors->first() }}</div>@endif
        <div class="mt-8 space-y-4">@forelse ($posts as $post)<article class="card p-5">
            <p class="text-sm font-semibold">{{ implode(' · ', array_filter([$post->listing_type === 'rent' ? 'To rent' : 'To buy', $post->country?->name ?? 'Any country', $post->budget ? 'Budget '.$post->currency.' '.number_format((float) $post->budget) : null, $post->min_area_ha ? 'At least '.(float) $post->min_area_ha.' ha' : null, $post->co_buy ? __('Open to a group buy') : null])) }}</p>
            <p class="mt-2 whitespace-pre-line break-words text-sm">{{ $post->description }}</p>
            @if ($canReply)<details class="mt-3"><summary class="inline-flex min-h-11 cursor-pointer items-center text-sm underline">{{ __('Reply') }}</summary>
                <form method="POST" action="{{ route('wanted.reply', $post->id) }}" hx-boost="false" class="mt-2 space-y-2">@csrf
                    <textarea name="message" required minlength="30" maxlength="1500" rows="4" class="field" aria-label="{{ __('Your reply') }}"></textarea>
                    <p class="text-xs text-navy/70">{{ __('The buyer sees your name and email address so they can answer you.') }}</p><button class="btn-primary">{{ __('Send reply') }}</button></form></details>@endif
        </article>@empty<p class="text-navy/70">{{ __('No posts yet. Be the first to say what you are looking for.') }}</p>@endforelse</div>

        <section class="mt-12 card p-6"><h2 class="text-2xl">{{ __('Tell owners what you want') }}</h2>
            <p class="mt-1 text-sm text-navy/70">{{ __('Your name and email are never shown on this page. Posts stay up for :days days. Leave contact details out of the description.', ['days' => \App\Models\WantedPost::DAYS]) }}</p>
            <form method="POST" action="{{ route('wanted.store') }}" hx-boost="false" class="mt-4 grid gap-3 sm:grid-cols-2">@csrf <x-honeypot />
                <x-field name="name" :label="__('Your name')" required maxlength="120" autocomplete="name" />
                <x-field name="email" :label="__('Your email')" type="email" required maxlength="160" autocomplete="email" />
                <label class="block text-sm font-medium">{{ __('Buy or rent') }}<select name="listing_type" class="field mt-1"><option value="sale">{{ __('I want to buy') }}</option><option value="rent" @selected(old('listing_type', request('listing_type')) === 'rent')>{{ __('I want to rent') }}</option></select></label>
                <label class="block text-sm font-medium">{{ __('Country') }}<select name="country_code" class="field mt-1"><option value="">{{ __('Any country') }}</option>@foreach ($countries as $code => $name)<option value="{{ $code }}" @selected(old('country_code') === $code)>{{ $name }}</option>@endforeach</select></label>
                <x-field name="budget" :label="__('Budget (optional)')" type="number" min="0" :value="is_numeric(request('budget')) ? request('budget') : null" />
                <label class="block text-sm font-medium">{{ __('Currency') }}<select name="currency" class="field mt-1">@foreach (\App\Support\Currency::SUPPORTED as $code)<option @selected(old('currency', request('currency')) === $code)>{{ $code }}</option>@endforeach</select></label>
                <x-field name="min_area_ha" :label="__('Smallest size in hectares (optional)')" type="number" min="0" step="0.1" wrap="sm:col-span-2" :value="is_numeric(request('min_area_ha')) ? request('min_area_ha') : null" />
                <x-field name="description" :label="__('What are you looking for, and what will you use it for?')" rows="4" required minlength="30" maxlength="1000" wrap="sm:col-span-2" />
                <label class="flex items-start gap-2 text-sm sm:col-span-2"><input type="checkbox" name="co_buy" value="1" class="mt-1" @checked(request('co_buy'))> <span>{{ __('I am open to buying together with other buyers (group buy)') }}</span></label>
                <label class="flex items-start gap-2 text-sm sm:col-span-2"><input type="checkbox" name="consent" value="1" required class="mt-1"> <span>{{ __('Publish this description, and let approved hosts email me through the site.') }}</span></label>
                <div class="sm:col-span-2"><x-turnstile /><button class="btn-primary">{{ __('Send for review') }}</button></div>
            </form></section>
    </div>
</x-app-layout>
