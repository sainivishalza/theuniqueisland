<x-app-layout title="FAQ" description="Common questions about buying and renting private islands.">
    <div class="mx-auto max-w-3xl px-4 py-10"><h1 class="text-4xl font-bold">Frequently asked questions</h1><div class="gold-rule mt-3"></div>
        <div class="mt-8 space-y-3">@foreach ($faqs as $f)<details class="card p-5"><summary class="cursor-pointer font-semibold">{{ $f->getTranslation('question', 'en') }}</summary><p class="mt-3 text-sm">{{ $f->getTranslation('answer', 'en') }}</p></details>@endforeach</div></div>
</x-app-layout>
