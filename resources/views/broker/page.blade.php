<x-app-layout title="{{ __('Your listings') }}" description="Private page for a listing partner.">
    <div class="mx-auto max-w-3xl space-y-8 px-4 py-10 sm:px-6">
        <div>
            <h1 class="text-3xl font-bold">{{ $host->display_name }}</h1>
            <p class="mt-2 text-sm text-navy/70">{{ __('This private page is for you only. Please do not forward the link.') }}</p>
        </div>
        @if (session('status'))<p class="rounded-xl bg-sand p-4" role="status">{{ session('status') }}</p>@endif
        @if ($errors->any())<p class="rounded-xl bg-sand p-4" role="alert">{{ $errors->first() }}</p>@endif

        @php $steps = [
            [__('Check your islands below'), $islands->isNotEmpty()],
            [__('Tell us if we may keep them'), in_array($host->permission_status, ['agreed', 'refused'], true)],
            [__('Accept the commission agreement'), (bool) $host->agreement_accepted_at],
            [__('Send better photos or documents'), false],
        ]; @endphp
        <ol class="grid gap-2 sm:grid-cols-2" aria-label="{{ __('Your steps') }}">@foreach ($steps as $n => [$label, $done])
            <li class="flex items-center gap-3 rounded-xl border border-navy/10 p-3 text-sm"><span class="flex h-7 w-7 flex-none items-center justify-center rounded-full {{ $done ? 'bg-teal-ink text-white' : 'bg-sand' }}">{{ $done ? '✓' : $n + 1 }}</span>{{ $label }}</li>
        @endforeach</ol>

        <section>
            <h2 class="text-xl font-semibold">{{ __('Your islands on our site') }} ({{ $islands->count() }})</h2>
            <ul class="mt-3 divide-y divide-navy/10 text-sm">
                @foreach ($islands as $island)
                    <li class="flex flex-wrap items-center justify-between gap-x-2 py-1">
                        @if ($island->status === 'live')<a class="inline-flex min-h-11 items-center underline" href="{{ route('islands.show', $island->slug) }}">{{ $island->getTranslation('title', 'en') }}</a>@else<span>{{ $island->getTranslation('title', 'en') }} ({{ __('not public') }})</span>@endif
                        <span>{{ $island->country?->name }}@if ($island->sale_price) · {{ $island->sale_currency }} {{ number_format((float) $island->sale_price) }}@endif</span>
                        @if ($island->status === 'live')<form method="post" action="{{ $links['sold'] }}" onsubmit="return confirm(@js(__('Mark this island as sold?')))">@csrf<input type="hidden" name="island" value="{{ $island->id }}"><button class="btn-ghost !py-1 text-xs">{{ __('It sold') }}</button></form>@endif
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="rounded-2xl bg-sand p-5">
            <h2 class="text-xl font-semibold">{{ __('May we keep these listings?') }}</h2>
            @if (in_array($host->permission_status, ['agreed', 'refused'], true))<p class="mt-1 text-sm">{{ $host->permission_status === 'agreed' ? __('Your answer: yes. You can change it below.') : __('Your answer: no. You can change it below.') }}</p>@endif
            <p class="mt-1 text-sm">{{ __('By choosing yes you confirm you may offer these islands and allow us to show their details and photos.') }}</p>
            <form method="post" action="{{ $links['answer'] }}" class="mt-4 flex flex-wrap gap-3">@csrf
                <button class="btn-primary" name="answer" value="yes">{{ __('Yes, keep my listings') }}</button>
                <button class="btn-ghost" name="answer" value="no">{{ __('No, remove them') }}</button>
            </form>
        </section>

        @if ($host->permission_status === 'agreed')
            <section>
                <h2 class="text-xl font-semibold">{{ __('Still available at these prices?') }}</h2>
                <form method="post" action="{{ $links['confirm'] }}" class="mt-3 space-y-3">@csrf
                    <label class="block text-sm" for="changes">{{ __('Anything changed? Leave empty if all is correct.') }}</label>
                    <textarea id="changes" name="changes" rows="4" maxlength="3000" class="w-full rounded-xl border border-navy/20 p-3"></textarea>
                    <button class="btn-primary">{{ __('Confirm') }}</button>
                </form>
            </section>
        @endif

        @if ($missing->isNotEmpty())
            <section>
                <h2 class="text-xl font-semibold">{{ __('Missing details') }} ({{ $missing->count() }})</h2>
                <p class="mt-1 text-sm">{{ __('For the map position, paste the two numbers from Google Maps, such as 10.12345, 120.54321.') }}</p>
                @foreach ($missing->take(30) as $row)
                    @continue($row['missing'] === ['photos'])
                    <form method="post" action="{{ $links['details'] }}" class="mt-3 flex flex-wrap items-end gap-3 border-b border-navy/10 pb-3">@csrf
                        <input type="hidden" name="island" value="{{ $row['island']->id }}">
                        <p class="w-full text-sm font-semibold">{{ $row['island']->getTranslation('title', 'en') }}</p>
                        @if (in_array('price', $row['missing'], true))<label class="text-sm">{{ __('New price') }}<input type="number" name="price" min="1" step="any" class="field mt-1 block"></label>
                            <label class="text-sm">{{ __('Currency') }}<select name="currency" class="field mt-1 block">@foreach (\App\Support\Currency::SUPPORTED as $code)<option>{{ $code }}</option>@endforeach</select></label>@endif
                        @if (in_array('map position', $row['missing'], true))<label class="text-sm">{{ __('Map position') }}<input name="position" placeholder="10.12345, 120.54321" class="field mt-1 block"></label>@endif
                        <button class="btn-ghost">{{ __('Send') }}</button>
                    </form>
                @endforeach
            </section>
        @endif

        <section>
            <h2 class="text-xl font-semibold">{{ __('Suggest a new price') }}</h2>
            <form method="post" action="{{ $links['price'] }}" class="mt-3 flex flex-wrap items-end gap-3">@csrf
                <label class="text-sm">{{ __('Island') }}<select name="island" class="field mt-1 block">@foreach ($islands as $island)<option value="{{ $island->id }}">{{ $island->getTranslation('title', 'en') }} ({{ $island->sale_currency }} {{ number_format((float) $island->sale_price) }})</option>@endforeach</select></label>
                <label class="text-sm">{{ __('New price') }}<input type="number" name="price" min="1" step="any" required class="field mt-1 block"></label>
                <button class="btn-ghost">{{ __('Send') }}</button>
            </form>
        </section>

        @if ($host->permission_status === 'agreed')
            <section>
                <h2 class="text-xl font-semibold">{{ __('A badge for your website') }}</h2>
                <img src="{{ route('badge.listed') }}" alt="" width="220" height="48" class="mt-3">
                <textarea readonly rows="3" class="mt-3 w-full rounded-xl border border-navy/20 p-3 text-xs" aria-label="{{ __('A badge for your website') }}"><a href="{{ route('hosts.show', $host) }}"><img src="{{ route('badge.listed') }}" alt="Listed on {{ config('app.name') }}" width="220" height="48"></a></textarea>
            </section>
        @endif

        @if ($terms)
            <section>
                <h2 class="text-xl font-semibold">{{ __('Commission agreement') }}</h2>
                <ol class="mt-3 list-decimal space-y-2 pl-5 text-sm">@foreach ($terms as $line)<li>{{ $line }}</li>@endforeach</ol>
                @if ($host->agreement_accepted_at)
                    <p class="mt-3 text-sm">{{ __('Accepted by :name on :date.', ['name' => $host->agreement_accepted_name, 'date' => $host->agreement_accepted_at->format('j M Y')]) }}</p>
                @else
                    <form method="post" action="{{ $links['accept'] }}" class="mt-4 space-y-3">@csrf
                        <label class="block text-sm" for="name">{{ __('Your full name') }}</label>
                        <input id="name" name="name" required maxlength="160" class="w-full rounded-xl border border-navy/20 p-3">
                        <label class="flex min-h-11 items-center gap-2 text-sm"><input type="checkbox" name="agree" value="1" required class="h-5 w-5 flex-none"> {{ __('I may sign for :company and I accept these terms.', ['company' => $host->display_name]) }}</label>
                        <div x-data="signature"><p class="text-sm">{{ __('Draw your signature with mouse or finger (optional)') }}</p>
                            <canvas x-ref="pad" width="600" height="180" class="mt-1 w-full max-w-xl touch-none rounded-xl border border-navy/20 bg-white" @pointerdown="start" @pointermove="move" @pointerup.window="stop" aria-label="{{ __('Signature box') }}"></canvas>
                            <input type="hidden" name="drawing" x-ref="out"><button type="button" class="btn-ghost mt-2 !py-1" @click="clear">{{ __('Clear') }}</button></div>
                        <button class="btn-primary">{{ __('Accept agreement') }}</button>
                    </form>
                @endif
                <p class="mt-3"><a class="underline" href="{{ $links['pdf'] }}">{{ __('Download as PDF') }}</a></p>
            </section>
        @endif

        <section>
            <h2 class="text-xl font-semibold">{{ __('Send us files') }}</h2>
            <form method="post" action="{{ $links['upload'] }}" enctype="multipart/form-data" class="mt-3 space-y-3">@csrf
                <label class="block text-sm" for="files">{{ __('Photos or documents (PDF, JPG, PNG; 10 MB each, 5 at most)') }}</label>
                <input id="files" type="file" name="files[]" multiple required accept=".pdf,.jpg,.jpeg,.png" class="block w-full text-sm">
                <button class="btn-ghost">{{ __('Send files') }}</button>
            </form>
        </section>

        <p class="text-sm">{{ __('Have an account?') }} <a class="underline" href="{{ route('host.dashboard') }}">{{ __('Sign in to see views and enquiries') }}</a></p>
    </div>
</x-app-layout>
