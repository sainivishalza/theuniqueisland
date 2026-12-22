@props(['island', 'step', 'steps', 'files' => false])
<x-panel title="List an island">
    <div class="panel-page max-w-3xl">
        <p class="text-sm"><a class="inline-flex min-h-11 items-center underline" href="{{ route('host.dashboard') }}">{{ __('Dashboard') }}</a> / {{ $island->getTranslation('title', 'en') }}</p>
        <ol class="mt-4 flex flex-wrap gap-2 text-xs">@foreach ($steps as $n => $label)<li><a href="{{ route('host.islands.wizard', [$island, $n]) }}" class="inline-flex min-h-11 items-center rounded-full px-4 {{ $n === $step ? 'bg-navy text-white' : 'bg-sand' }}">{{ $n }}. {{ __($label) }}</a></li>@endforeach</ol>
        <h1 class="mt-6 text-3xl font-bold">{{ __($steps[$step]) }}</h1><div class="gold-rule mt-3"></div>
        @if (session('status'))<p class="mt-4 alert alert-success">{{ session('status') }}</p>@endif
        @if ($errors->any())<ul class="mt-4 alert alert-error">@foreach ($errors->all() as $e)@foreach ((array) $e as $m)<li>{{ $m }}</li>@endforeach @endforeach</ul>@endif
        <form method="POST" action="{{ route('host.islands.wizard.save', [$island, $step]) }}" @if ($files) enctype="multipart/form-data" @endif hx-boost="false" x-data="labelled" class="mt-6 space-y-4">@csrf
            {{ $slot }}
            <div class="flex justify-between pt-4">
                @if ($step > 1)<a class="btn-ghost" href="{{ route('host.islands.wizard', [$island, $step - 1]) }}">{{ __('Back') }}</a>@else<span></span>@endif
                <div class="flex gap-2"><button name="stay" value="1" class="btn-ghost">{{ __('Save') }}</button><button class="btn-primary">{{ __('Save and continue') }}</button></div>
            </div>
        </form>
    </div>
</x-panel>
