@if (config('agent.viewing_on_island_page', true) && $island->status === 'live')
    @php($slots = \App\Support\Slots::open())
    <section id="viewing" class="mt-8 scroll-mt-24 rounded-2xl bg-sand/60 p-6" x-data="{ mode: '{{ old('mode', 'video') }}' }">
        <h2 class="text-2xl font-semibold">{{ __('See this island before you decide') }}</h2><div class="gold-rule my-3"></div>
        <p class="text-sm">{{ __('Book a live video call, or a call to plan a visit. We call you at the time you pick and confirm everything with the owner. It is free, and nothing is paid here.') }}</p>
        @if (session('viewing_status'))<p class="mt-3 alert alert-success">{{ session('viewing_status') }}</p>@endif
        @if ($slots === [])<p class="mt-3 text-sm">{{ __('No call times are free right now.') }} <a class="underline" href="{{ url('/contact') }}?topic=walkthrough">{{ __('Ask for a call') }}</a></p>
        @else
        <form method="POST" action="{{ route('islands.viewing', $island->slug) }}" class="mt-4 grid gap-3 sm:grid-cols-2" hx-boost="false">@csrf <x-honeypot />
            <fieldset class="sm:col-span-2"><legend class="text-sm font-medium">{{ __('How would you like to see it?') }}</legend>
                <div class="mt-1 flex flex-wrap gap-4 text-sm"><label class="inline-flex min-h-11 items-center gap-2"><input type="radio" name="mode" value="video" x-model="mode"> {{ __('Live video call') }}</label>
                    <label class="inline-flex min-h-11 items-center gap-2"><input type="radio" name="mode" value="visit" x-model="mode"> {{ __('Visit the island') }}</label></div></fieldset>
            <label class="block text-sm font-medium">{{ __('Call time') }}<select name="slot" required class="field mt-1"><option value="">{{ __('Pick a time') }}</option>@foreach ($slots as $value => $label)<option value="{{ $value }}" @selected(old('slot') === $value)>{{ $label }}</option>@endforeach</select></label>
            <label class="block text-sm font-medium" x-show="mode === 'visit'" x-cloak>{{ __('Day you would like to visit') }}<input type="date" name="visit_on" value="{{ old('visit_on') }}" min="{{ today()->addDay()->toDateString() }}" class="field mt-1" :required="mode === 'visit'"></label>
            <x-field name="name" :label="__('Your name')" required maxlength="120" autocomplete="name" :value="auth()->user()?->name" />
            <x-field name="phone" :label="__('Phone number with country code')" type="tel" required maxlength="40" autocomplete="tel" />
            <x-field name="email" :label="__('Email')" type="email" required maxlength="160" autocomplete="email" :value="auth()->user()?->email" />
            <x-field name="note" :label="__('Anything we should know (optional)')" rows="2" maxlength="1000" />
            <div class="sm:col-span-2"><x-turnstile /><button class="btn-primary">{{ __('Book my call') }}</button>
                <p class="mt-2 text-xs text-navy/70">{{ __('We use your number only to call you about this island. Never pay a deposit to see an island.') }}</p></div>
        </form>
        @endif
    </section>
@endif
