@php($items = \App\Models\Testimonial::latest()->take(max(1, min((int) ($d['count'] ?? 3), 12)))->get())
@if ($items->isNotEmpty())
    <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6"><h2 class="text-3xl font-bold">{{ $d['title'] ?? 'What people say' }}</h2><div class="gold-rule mt-3"></div>
        <div class="mt-8 grid gap-6 md:grid-cols-3">@foreach ($items as $t)<figure class="card p-8"><blockquote>“{{ $t->quote }}”</blockquote><figcaption class="mt-4 text-sm font-semibold">{{ $t->author }} <span class="font-normal text-navy/60">{{ $t->role }}</span></figcaption></figure>@endforeach</div></section>
@endif
