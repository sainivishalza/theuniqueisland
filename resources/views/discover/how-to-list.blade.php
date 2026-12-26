<x-app-layout :title="__('List your private island for sale or rent, free')" :description="__('List your private island for free in a few minutes: what you need, how it works and what happens next.')">
    <div class="mx-auto max-w-3xl px-4 py-10"><h1 class="text-4xl font-bold">{{ __('How to list your island') }}</h1><div class="gold-rule mt-3"></div>
        <p class="mt-6">{{ __('Owners and brokers list for free. We earn a commission only when a sale or rental we introduced closes.') }}</p>
        @if ($video && preg_match('~(?:youtube\.com/watch\?v=|youtu\.be/)([\w-]{11})~', $video, $m))
            <div x-data="{ on: false }" class="mt-6 aspect-video overflow-hidden rounded-2xl bg-navy"><button x-show="!on" type="button" @click="on = true" class="flex h-full w-full items-center justify-center text-white"><span class="text-5xl" aria-hidden="true">▶</span><span class="sr-only">{{ __('Play the video') }}</span></button>
                <template x-if="on"><iframe src="https://www.youtube-nocookie.com/embed/{{ $m[1] }}?autoplay=1" class="h-full w-full" title="{{ __('How to list your island') }}" allow="autoplay; fullscreen" allowfullscreen loading="lazy"></iframe></template></div>
        @elseif ($video)<p class="mt-6"><a class="underline" href="{{ $video }}" rel="noopener" target="_blank">{{ __('Watch the video') }}</a></p>@endif
        <ol class="mt-8 list-decimal space-y-3 ps-5">
            <li>{{ __('Create your free account and choose "List an island".') }}</li>
            <li>{{ __('Add the basics: name, country, size, price or "price on request", and how people get there.') }}</li>
            <li>{{ __('Upload at least five good photos; aerial photos get the most interest.') }}</li>
            <li>{{ __('Tell us how you own the island (freehold, lease or company) so buyers see it plainly.') }}</li>
            <li>{{ __('We check the listing, usually within two working days, and put it live.') }}</li>
            <li>{{ __('Enquiries come to you by email and in your dashboard. You see how many people view each listing.') }}</li>
        </ol>
        <p class="mt-8"><a class="btn-primary" href="{{ route('host.become') }}">{{ __('List your island for free') }}</a></p>
    </div>
</x-app-layout>
