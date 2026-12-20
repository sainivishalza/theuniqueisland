<x-app-layout title="Your enquiry" description="Private page for a buyer.">
    <div class="mx-auto max-w-2xl space-y-6 px-4 py-10 sm:px-6">
        <h1 class="text-3xl font-bold">Hello {{ $deal->buyer_name }}</h1>
        @if ($deal->island)<p>Your enquiry about @if ($deal->island->status === 'live')<a class="underline" href="{{ route('islands.show', $deal->island->slug) }}">{{ $deal->island->getTranslation('title', 'en') }}</a>@else<strong>{{ $deal->island->getTranslation('title', 'en') }}</strong>@endif</p>@endif
        <ol class="space-y-2">
            @foreach (\App\Models\Deal::STAGES as $key => $label)
                @continue($key === 'lost' && $deal->stage !== 'lost')
                <li class="rounded-xl p-3 {{ $deal->stage === $key ? 'bg-sand font-semibold' : 'border border-navy/10' }}">{{ $label }}@if ($deal->stage === $key) (now)@endif</li>
            @endforeach
        </ol>
        <p class="text-sm text-navy/70">Questions? Reply to our last email. We never ask you to pay a deposit through this site.</p>
    </div>
</x-app-layout>
