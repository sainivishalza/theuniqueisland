<x-app-layout title="Scam alerts" description="Fraud patterns to watch for when buying or renting a private island, and how to stay safe.">
    <div class="mx-auto max-w-3xl px-4 py-10"><h1 class="text-4xl font-bold">Scam alerts</h1><div class="gold-rule mt-3"></div>
        <p class="mt-4 rounded-xl bg-gold/10 p-3 text-sm">General rule: <strong>never send a deposit, fee or money transfer before an independent lawyer has checked the title and you have seen the island.</strong> We never take payments on this site. Found something suspicious? Use <em>Report this listing</em> on any island page.</p>
        <div class="mt-8 space-y-6">@forelse ($alerts as $a)<article class="card p-5"><h2 class="text-xl font-semibold">{{ $a->title }}</h2><p class="mt-2 whitespace-pre-line text-sm">{{ $a->body }}</p><p class="mt-2 text-xs text-navy/70">Added {{ $a->created_at->format('j F Y') }}</p></article>
        @empty<p class="text-navy/70">No alerts published right now. The rule above always applies.</p>@endforelse</div></div>
</x-app-layout>
