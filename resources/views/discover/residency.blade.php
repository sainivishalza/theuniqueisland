<x-app-layout :title="__('Islands and residency by investment')" :description="__('What buying an island does and does not do for residency or citizenship, and where to check the rules.')">
    <div class="mx-auto max-w-3xl px-4 py-10"><h1 class="text-4xl font-bold">{{ __('Islands and residency by investment') }}</h1><div class="gold-rule mt-3"></div>
        <p class="mt-6">{{ __('Buyers often ask whether owning an island gives them the right to live in that country. Usually it does not on its own: owning property and having a visa or residency are separate.') }}</p>
        <ul class="mt-4 list-disc space-y-2 ps-5 text-sm">
            <li>{{ __('Some countries run residency or citizenship programmes for investors. Their rules, minimum amounts and approved investments change often, and a private island may or may not qualify.') }}</li>
            <li>{{ __('Some countries limit or forbid foreign ownership of land, especially on the coast and islands; buyers then use a local company or a long lease.') }}</li>
            <li>{{ __('Only a lawyer licensed in that country, ideally one who handles both property and immigration, can tell you what applies to you.') }}</li>
        </ul>
        @if ($guides->isNotEmpty())<h2 class="mt-8 text-2xl font-semibold">{{ __('Buying guides checked by local firms') }}</h2><div class="gold-rule my-3"></div>
            <ul class="grid gap-2 text-sm sm:grid-cols-2">@foreach ($guides as $guide)<li><a class="underline" href="{{ route('buying-guides.show', strtolower($guide->country_code)) }}">{{ $guide->country?->name }}</a></li>@endforeach</ul>@endif
        <p class="mt-8 text-sm">@if (\App\Models\Provider::published()->exists())<a class="underline" href="{{ route('directory') }}">{{ __('Find a lawyer in the directory') }}</a> · @endif <a class="underline" href="{{ route('guides.index') }}">{{ __('Read the buying guides') }}</a></p>
        <p class="mt-6 text-xs text-navy/70">{{ __('General information only, not legal or immigration advice.') }}</p>
    </div>
</x-app-layout>
