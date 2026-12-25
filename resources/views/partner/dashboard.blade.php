<x-panel :title="__('Partner firm')">
    <div class="panel-page max-w-4xl"><div class="panel-hero"><p class="text-xs uppercase tracking-[0.25em] text-gold">{{ __('Partner firm') }}</p><h1>{{ $provider->name }}</h1></div>
        @if (session('status'))<p class="mt-4 alert alert-success">{{ session('status') }}</p>@endif
        <section class="mt-6 card p-5 text-sm" aria-label="{{ __('Your directory listing') }}"><h2 class="text-lg font-semibold">{{ __('Your directory listing') }}</h2>
            <p class="mt-1 text-navy/70">{{ $provider->is_published ? __('Your firm is shown in our directory of independent firms.') : __('Your firm is not shown in our directory yet. Our team publishes it after checking your details.') }}</p>
            @if ($canEdit)
                <form method="POST" action="{{ route('partner.profile') }}" class="mt-4 grid gap-4 sm:grid-cols-2" hx-boost="false">@csrf
                    <fieldset class="sm:col-span-2"><legend class="font-medium">{{ __('What your firm handles') }}</legend><div class="mt-1 flex flex-wrap gap-x-5">@foreach (\App\Models\Provider::SERVICES as $key => $label)<label class="flex min-h-11 items-center gap-2"><input type="checkbox" name="services[]" value="{{ $key }}" @checked(in_array($key, (array) $provider->services, true)) class="h-5 w-5">{{ __($label) }}</label>@endforeach</div></fieldset>
                    <label class="block font-medium">{{ __('Countries you serve') }}<select name="countries_served[]" multiple size="6" class="field mt-1">@foreach ($countries as $code => $name)<option value="{{ $code }}" @selected(in_array($code, (array) $provider->countries_served, true))>{{ $name }}</option>@endforeach</select></label>
                    <x-field name="languages" :label="__('Languages you work in')" maxlength="120" :value="$provider->languages" />
                    <button class="btn-primary justify-self-start">{{ __('Save') }}</button>
                </form>
            @endif
        </section>
        <p class="mt-6 text-sm text-navy/70">{{ __('These are the deals our team asked you to help with. Talk with the buyer and our team in each deal\'s chat.') }}</p>
        @include('deals.partials.list', ['deals' => $deals])
    </div>
</x-panel>
