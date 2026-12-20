<x-app-layout title="Your listings" description="Private page for a listing partner.">
    <div class="mx-auto max-w-3xl space-y-8 px-4 py-10 sm:px-6">
        <div>
            <h1 class="text-3xl font-bold">{{ $host->display_name }}</h1>
            <p class="mt-2 text-sm text-navy/70">This private page is for you only. Please do not forward the link.</p>
        </div>
        @if (session('status'))<p class="rounded-xl bg-sand p-4" role="status">{{ session('status') }}</p>@endif
        @if ($errors->any())<p class="rounded-xl bg-sand p-4" role="alert">{{ $errors->first() }}</p>@endif

        <section>
            <h2 class="text-xl font-semibold">Your islands on our site ({{ $islands->count() }})</h2>
            <ul class="mt-3 divide-y divide-navy/10 text-sm">
                @foreach ($islands as $island)
                    <li class="flex flex-wrap justify-between gap-2 py-2">
                        @if ($island->status === 'live')<a class="underline" href="{{ route('islands.show', $island->slug) }}">{{ $island->getTranslation('title', 'en') }}</a>@else<span>{{ $island->getTranslation('title', 'en') }} (not public)</span>@endif
                        <span>{{ $island->country?->name }}@if ($island->sale_price) · {{ $island->sale_currency }} {{ number_format((float) $island->sale_price) }}@endif</span>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="rounded-2xl bg-sand p-5">
            <h2 class="text-xl font-semibold">May we keep these listings?</h2>
            @if (in_array($host->permission_status, ['agreed', 'refused'], true))<p class="mt-1 text-sm">Your answer: <strong>{{ $host->permission_status === 'agreed' ? 'yes' : 'no' }}</strong>. You can change it below.</p>@endif
            <p class="mt-1 text-sm">By choosing yes you confirm you may offer these islands and allow us to show their details and photos.</p>
            <form method="post" action="{{ $links['answer'] }}" class="mt-4 flex flex-wrap gap-3">@csrf
                <button class="btn-primary" name="answer" value="yes">Yes, keep my listings</button>
                <button class="btn-ghost" name="answer" value="no">No, remove them</button>
            </form>
        </section>

        @if ($host->permission_status === 'agreed')
            <section>
                <h2 class="text-xl font-semibold">Still available at these prices?</h2>
                <form method="post" action="{{ $links['confirm'] }}" class="mt-3 space-y-3">@csrf
                    <label class="block text-sm" for="changes">Anything changed? Leave empty if all is correct.</label>
                    <textarea id="changes" name="changes" rows="4" maxlength="3000" class="w-full rounded-xl border border-navy/20 p-3"></textarea>
                    <button class="btn-primary">Confirm</button>
                </form>
            </section>
        @endif

        @if ($terms)
            <section>
                <h2 class="text-xl font-semibold">Commission agreement</h2>
                <ol class="mt-3 list-decimal space-y-2 pl-5 text-sm">@foreach ($terms as $line)<li>{{ $line }}</li>@endforeach</ol>
                @if ($host->agreement_accepted_at)
                    <p class="mt-3 text-sm">Accepted by {{ $host->agreement_accepted_name }} on {{ $host->agreement_accepted_at->format('j F Y') }}.</p>
                @else
                    <form method="post" action="{{ $links['accept'] }}" class="mt-4 space-y-3">@csrf
                        <label class="block text-sm" for="name">Your full name</label>
                        <input id="name" name="name" required maxlength="160" class="w-full rounded-xl border border-navy/20 p-3">
                        <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="agree" value="1" required class="mt-1"> I may sign for {{ $host->display_name }} and I accept these terms.</label>
                        <button class="btn-primary">Accept agreement</button>
                    </form>
                @endif
                <p class="mt-3"><a class="underline" href="{{ $links['pdf'] }}">Download as PDF</a></p>
            </section>
        @endif
    </div>
</x-app-layout>
