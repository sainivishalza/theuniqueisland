@php($faqs = \App\Models\Faq::orderBy('sort')->take(max(1, min((int) ($d['count'] ?? 6), 30)))->get())
<section class="mx-auto max-w-3xl px-4 py-14"><h2 class="text-3xl font-bold">{{ $d['title'] ?? 'Questions' }}</h2><div class="gold-rule mt-3"></div>
    <div class="mt-6 space-y-3">@foreach ($faqs as $f)<details class="card p-5"><summary class="cursor-pointer font-semibold">{{ $f->getTranslation('question', 'en') }}</summary><p class="mt-3 text-sm">{{ $f->getTranslation('answer', 'en') }}</p></details>@endforeach</div></section>
