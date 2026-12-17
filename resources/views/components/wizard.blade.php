@props(['island', 'step', 'steps', 'files' => false])
<x-app-layout title="List an island">
    <div class="mx-auto max-w-3xl px-4 py-10">
        <p class="text-sm"><a class="underline" href="{{ route('host.dashboard') }}">Dashboard</a> / {{ $island->getTranslation('title', 'en') }}</p>
        <ol class="mt-4 flex flex-wrap gap-2 text-xs">@foreach ($steps as $n => $label)<li><a href="{{ route('host.islands.wizard', [$island, $n]) }}" class="rounded-full px-3 py-1.5 {{ $n === $step ? 'bg-navy text-white' : 'bg-sand' }}">{{ $n }}. {{ $label }}</a></li>@endforeach</ol>
        <h1 class="mt-6 text-3xl font-bold">{{ $steps[$step] }}</h1><div class="gold-rule mt-3"></div>
        @if (session('status'))<p class="mt-4 rounded-xl bg-teal/10 p-3 text-sm text-teal-ink">{{ session('status') }}</p>@endif
        @if ($errors->any())<ul class="mt-4 rounded-xl bg-red-50 p-3 text-sm text-red-700">@foreach ($errors->all() as $e)@foreach ((array) $e as $m)<li>{{ $m }}</li>@endforeach @endforeach</ul>@endif
        <form method="POST" action="{{ route('host.islands.wizard.save', [$island, $step]) }}" @if ($files) enctype="multipart/form-data" @endif hx-boost="false" class="mt-6 space-y-4">@csrf
            {{ $slot }}
            <div class="flex justify-between pt-4">
                @if ($step > 1)<a class="btn-ghost" href="{{ route('host.islands.wizard', [$island, $step - 1]) }}">Back</a>@else<span></span>@endif
                <div class="flex gap-2"><button name="stay" value="1" class="btn-ghost">Save</button><button class="btn-primary">Save and continue</button></div>
            </div>
        </form>
    </div>
</x-app-layout>
