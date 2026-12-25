<x-panel title="Your account">
    <div class="panel-page max-w-6xl">
        <div class="panel-hero"><p class="text-xs uppercase tracking-[0.25em] text-gold">{{ __('My account') }}</p><h1>{{ __('Welcome back') }}, {{ \Illuminate\Support\Str::before(auth()->user()->name.' ', ' ') }}</h1><p>{{ __('Your saved islands, searches and conversations in one place.') }}</p>
            <div class="mt-4 flex flex-wrap gap-3"><a href="{{ route('islands.index') }}" class="btn-gold">{{ __('Browse islands') }}</a>@if (auth()->user()->host?->status === 'approved')<a href="{{ route('host.dashboard') }}" class="btn-ghost !border-white/60 !text-white">{{ __('Host dashboard') }}</a>@else<a href="{{ route('host.become') }}" class="btn-ghost !border-white/60 !text-white">{{ __('List your island') }}</a>@endif</div></div>
        @if (session('status'))<p class="mt-4 alert alert-success">{{ session('status') }}</p>@endif
        <div class="mt-6 grid gap-4 sm:grid-cols-3">
            @foreach ([[__('Favourites'), $favourites, route('favourites.index'), __('Islands you saved')], [__('Saved searches'), $searches, route('searches.index'), __('Email alerts')], [__('My enquiries'), $enquiries, route('account.enquiries'), __('Sent to hosts')]] as [$label, $n, $url, $hint])
                <a href="{{ $url }}" class="panel-stat"><span class="panel-stat-n">{{ $n }}</span><span class="font-semibold">{{ $label }}</span><span class="text-xs text-navy/70">{{ $hint }} →</span></a>@endforeach
        </div>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <a href="{{ route('account.profile') }}" class="panel-stat"><span class="font-semibold">{{ __('Profile and privacy') }}</span><span class="text-xs text-navy/70">{{ __('Name, currency, your data') }} →</span></a>
            <a href="{{ route('security.show') }}" class="panel-stat"><span class="font-semibold">{{ __('Security') }}</span><span class="text-xs text-navy/70">{{ __('Password and two-factor') }} →</span></a>
        </div>
        @if ($wanted->isNotEmpty())
            <section class="mt-10" aria-label="{{ __('Your island wanted posts') }}"><h2 class="text-2xl font-semibold">{{ __('Your island wanted posts') }}</h2>
                <ul class="mt-4 space-y-3">@foreach ($wanted as $post)<li class="card flex flex-wrap items-center justify-between gap-3 p-4 text-sm"><div><p class="font-semibold">{{ \Illuminate\Support\Str::limit($post->description, 90) }}</p>
                    <p class="text-navy/70">{{ ['pending' => __('Waiting for our check'), 'approved' => __('On the board'), 'closed' => __('Closed')][$post->status] ?? $post->status }} · {{ trans_choice(':count reply|:count replies', $post->replies_count, ['count' => $post->replies_count]) }}</p></div>
                    @if ($post->status !== 'closed')<form method="POST" action="{{ route('account.wanted.close', $post->id) }}" hx-boost="false">@csrf<button class="btn-ghost">{{ __('I found one, close it') }}</button></form>@endif</li>@endforeach</ul></section>
        @endif
        @if ($recommended->isNotEmpty())
            <section class="mt-10" aria-label="Recommended islands"><h2 class="text-2xl font-semibold">{{ __('Islands you might like') }}</h2><p class="text-sm text-navy/70">{{ __('Based on the islands you saved. Nothing else about you is tracked.') }}</p>
                <div class="mt-4 grid gap-6 sm:grid-cols-2">@foreach ($recommended as $island)<x-island-card :island="$island" :level="2" />@endforeach</div></section>
        @endif
        @unless (auth()->user()->host)<p class="mt-8 text-sm">{{ __('Own an island?') }} <a class="underline" href="{{ route('host.become') }}">{{ __('Become a host') }}</a>.</p>@endunless
    </div>
</x-panel>
