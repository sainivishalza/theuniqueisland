<x-app-layout :title="__('Island packages for investors')" :description="__('Groups of private islands offered together, for investors who want more than one.')">
    <div class="mx-auto max-w-4xl px-4 py-10"><h1 class="text-4xl font-bold">{{ __('Island packages for investors') }}</h1><div class="gold-rule mt-3"></div>
        <p class="mt-4">{{ __('Some investors want two or more islands: a resort with a supply island, or a group in one region. These packages put such islands together. Each island keeps its own seller and its own checks.') }}</p>
        <div class="mt-8 space-y-4">@forelse ($packages as $package)<a href="{{ route('packages.show', $package->slug) }}" class="card block p-5"><p class="font-display text-xl font-semibold">{{ $package->title }}</p>@if ($package->intro)<p class="mt-1 text-sm text-navy/70">{{ \Illuminate\Support\Str::limit($package->intro, 200) }}</p>@endif<p class="mt-2 text-sm">{{ trans_choice(':count island|:count islands', count((array) $package->island_ids), ['count' => count((array) $package->island_ids)]) }}</p></a>
            @empty<p class="text-sm text-navy/70">{{ __('No packages right now. Tell us what you are looking for and we will put one together.') }} <a class="underline" href="{{ route('wanted') }}">{{ __('Post what you are looking for') }}</a></p>@endforelse</div>
    </div>
</x-app-layout>
