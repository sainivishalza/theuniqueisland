<x-app-layout title="A quick question">
<div class="mx-auto max-w-xl px-4 py-16">
    <h1 class="text-3xl font-bold">Where does it stand?</h1>
    <p class="mt-3 text-navy/80">{{ $deal->island?->getTranslation('title', 'en') }}</p>
    <form method="POST" action="{{ $action }}" class="mt-6 space-y-3" hx-boost="false">@csrf
        @foreach ($answers as $value => $label)<button name="answer" value="{{ $value }}" class="btn-ghost w-full">{{ $label }}</button>@endforeach
    </form>
</div>
</x-app-layout>
