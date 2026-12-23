<x-app-layout :title="__('Plans for island owners')" :description="__('List your private island on The Unique Island: free and paid plans for hosts.')">
    <div class="mx-auto max-w-5xl px-4 py-10"><x-header-photo slug="tic-toc-islands-lwgac" /><h1 class="text-4xl font-bold">{{ __('Plans for island owners') }}</h1><div class="gold-rule mt-3"></div>
        <p class="mt-4 text-sm">{{ __('Every island is reviewed before it goes live. We never take payment for a sale or rental: plans only pay for listing space and visibility.') }}</p>
        <div class="mt-8 grid gap-4 md:grid-cols-3">@foreach ($plans as $p)
            <article class="card p-6"><p class="eyebrow">{{ $p->isFree() && strcasecmp($p->name, 'Free') === 0 ? __('Plan') : $p->name }}</p>@unless ($p->isFree() && strcasecmp($p->name, 'Free') === 0)<p class="mt-1 font-display text-3xl font-bold">{{ $p->isFree() ? __('Free') : $p->currency.' '.number_format((float) $p->price, 2) }}@if ($p->period_days && ! $p->isFree())<span class="font-sans text-sm font-normal"> / {{ $p->period_days }} days</span>@endif</p>@else<p class="mt-1 font-display text-3xl font-bold">{{ $p->name }}</p>@endunless
                <ul class="mt-4 list-disc space-y-1 pl-5 text-sm"><li>{{ $p->max_islands === null ? __('Unlimited islands') : __('Up to :n islands', ['n' => $p->max_islands]) }}</li>@if ($p->featured)<li>{{ __('Shown first, with a Featured badge') }}</li>@endif</ul>
                @if ($p->description)<p class="mt-2 text-sm text-navy/70">{{ __($p->description) }}</p>@endif</article>@endforeach</div>
        <p class="mt-8"><a class="btn-primary" href="{{ route('host.become') }}">{{ __('Become a host') }}</a></p></div>
</x-app-layout>
