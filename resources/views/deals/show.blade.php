<x-panel :title="__('Deal chat')">
    <div class="panel-page max-w-4xl">
        <div class="panel-hero"><p class="text-xs uppercase tracking-[0.25em] text-gold">{{ __('Deal chat') }}</p><h1>{{ $deal->island?->getTranslation('title', 'en') ?? __('Island deal') }}</h1></div>
        @if (session('status'))<p class="mt-4 alert alert-success">{{ session('status') }}</p>@endif
        <p class="mt-4 text-sm text-navy/70">{{ __('Only the people in this deal and our team can read this chat. Never pay a deposit before an independent lawyer has checked the title.') }}</p>
        @if ($guide)
            <p class="mt-2 text-sm"><a class="underline" href="{{ route('buying-guides.show', strtolower($guide->country_code)) }}">{{ __('Read the buying guide for this country') }}</a></p>
        @endif
        @if (in_array($role, ['partner', 'admin'], true))
            <p class="mt-2 text-sm"><a class="underline" href="{{ route('deals.pack', $deal) }}">{{ __('Open the deal pack') }}</a></p>
        @endif
        @if ($role === 'buyer' && config('agent.viewing_booking', true))
            <details class="mt-6 card p-4" @if ($deal->viewing_requested_at) open @endif>
                <summary class="cursor-pointer font-semibold">{{ __('Ask for a viewing') }}</summary>
                @if ($deal->viewing_requested_at)
                    <p class="mt-2 text-sm">{{ __('You asked for a viewing on :dates. Our team will confirm a date here.', ['dates' => implode(', ', $deal->viewing_options ?? [])]) }}</p>
                @endif
                <form method="POST" action="{{ route('deals.viewing', $deal) }}" class="mt-3 grid gap-3 sm:grid-cols-3">@csrf
                    @foreach ([0, 1, 2] as $i)
                        <label class="text-sm">{{ __('Date that suits you') }} {{ $i + 1 }}<input type="date" name="dates[]" class="field mt-1" min="{{ now()->addDay()->toDateString() }}" @if ($i === 0) required @endif></label>
                    @endforeach
                    <label class="text-sm">{{ __('How') }}
                        <select name="mode" class="field mt-1"><option value="visit">{{ __('Visit the island') }}</option><option value="video">{{ __('Live video call') }}</option></select></label>
                    <label class="text-sm sm:col-span-2">{{ __('Anything we should know (optional)') }}<input type="text" name="note" maxlength="300" class="field mt-1"></label>
                    @error('dates')<p class="sm:col-span-3 alert alert-error">{{ $message }}</p>@enderror
                    <div class="sm:col-span-3"><button class="btn-primary !py-2">{{ __('Send the request') }}</button> <span class="text-sm text-navy/70">{{ __('Nothing is booked until our team confirms it.') }}</span></div>
                </form>
            </details>
        @endif
        @if ($role === 'buyer')
            <details class="mt-6 card p-4" @if (! $deal->buyer_citizenship && ! $deal->buying_as) open @endif>
                <summary class="cursor-pointer font-semibold">{{ __('Help a partner firm prepare (all optional)') }}</summary>
                <form method="POST" action="{{ route('deals.intake', $deal) }}" class="mt-3 grid gap-3 sm:grid-cols-3">@csrf
                    <label class="text-sm">{{ __('Your citizenship') }}
                        <select name="buyer_citizenship" class="field mt-1"><option value="">{{ __('Prefer not to say') }}</option>
                            @foreach ($countries as $code => $name)<option value="{{ $code }}" @selected($deal->buyer_citizenship === $code)>{{ $name }}</option>@endforeach
                        </select></label>
                    <label class="text-sm">{{ __('Buying as') }}
                        <select name="buying_as" class="field mt-1"><option value="">{{ __('Prefer not to say') }}</option>
                            <option value="person" @selected($deal->buying_as === 'person')>{{ __('In my own name') }}</option>
                            <option value="company" @selected($deal->buying_as === 'company')>{{ __('Through a company') }}</option>
                            <option value="unsure" @selected($deal->buying_as === 'unsure')>{{ __('Not sure yet') }}</option>
                        </select></label>
                    <label class="text-sm">{{ __('When would you like to buy?') }}
                        <select name="buyer_timeline" class="field mt-1"><option value="">{{ __('Prefer not to say') }}</option>
                            <option value="3m" @selected($deal->buyer_timeline === '3m')>{{ __('Within 3 months') }}</option>
                            <option value="6m" @selected($deal->buyer_timeline === '6m')>{{ __('Within 6 months') }}</option>
                            <option value="12m" @selected($deal->buyer_timeline === '12m')>{{ __('Within a year') }}</option>
                            <option value="later" @selected($deal->buyer_timeline === 'later')>{{ __('Later or not sure') }}</option>
                        </select></label>
                    <div class="sm:col-span-3"><button class="btn-primary !py-2">{{ __('Save') }}</button></div>
                </form>
            </details>
            @if ($firms->isNotEmpty())
                <div class="mt-4 card p-4">
                    <h2 class="font-semibold">{{ __('Consult with a lawyer') }}</h2>
                    <p class="mt-1 text-sm text-navy/70">{{ __('These independent firms were approved by our team for this country. Listed by what they handle, then by name. The Unique Island gives no legal advice: choose and check your own lawyer.') }}</p>
                    @if ($deal->buyer_citizenship && $deal->island && $deal->buyer_citizenship !== $deal->island->country_code)
                        <p class="mt-2 text-sm">{{ __('Buying property usually does not give a visa or residency, and some countries limit what foreigners may own. The firm confirms what applies to you.') }}</p>
                    @endif
                    @error('provider_id')<p class="mt-2 alert alert-error">{{ $message }}</p>@enderror
                    <ul class="mt-3 space-y-2">@foreach ($firms as $match)
                        <li class="flex flex-wrap items-center justify-between gap-2">
                            <span><strong>{{ $match['provider']->name }}</strong> <span class="text-sm text-navy/70">· {{ collect($match['provider']->serviceList() ?: ['property'])->map(fn ($s) => __(\App\Models\Provider::SERVICES[$s]))->implode(', ') }}</span></span>
                            <form method="POST" action="{{ route('deals.meeting', $deal) }}">@csrf<input type="hidden" name="provider_id" value="{{ $match['provider']->id }}"><button class="btn-primary !py-2">{{ __('Book a meeting') }}</button></form>
                        </li>
                    @endforeach</ul>
                </div>
            @endif
        @endif
        <div class="mt-6" hx-get="{{ route('deals.messages', $deal) }}" hx-trigger="every 10s [document.visibilityState === 'visible']" hx-swap="innerHTML" aria-live="polite">
            @include('deals.partials.messages', ['messages' => $messages, 'deal' => $deal])
        </div>
        <form method="POST" action="{{ route('deals.messages.store', $deal) }}" class="mt-4 space-y-2" id="latest" enctype="multipart/form-data">@csrf
            <label for="deal-body" class="sr-only">{{ __('Your message') }}</label>
            <textarea id="deal-body" name="body" rows="3" maxlength="3000" class="field" placeholder="{{ __('Your message') }}">{{ old('body') }}</textarea>
            <label class="block text-sm">{{ __('Share a document (PDF, Word, Excel or photo, up to 10 MB)') }} <input type="file" name="file" class="mt-1 block text-sm" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx"></label>
            @error('body')<p class="alert alert-error">{{ $message }}</p>@enderror
            @error('file')<p class="alert alert-error">{{ $message }}</p>@enderror
            <button class="btn-primary !py-2">{{ __('Send') }}</button>
        </form>
    </div>
</x-panel>
