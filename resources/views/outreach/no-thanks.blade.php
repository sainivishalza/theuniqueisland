<x-app-layout :title="__('No more emails')">
    <div class="mx-auto max-w-xl px-4 py-16 text-center"><h1 class="text-4xl font-bold">{{ __('No more emails') }}</h1><div class="gold-rule mx-auto mt-4"></div>
        <p class="mt-6">{{ __('Press the button and we will not write to you again.') }}</p>
        <form method="POST" action="{{ $action }}" class="mt-8">@csrf<x-button type="submit">{{ __('Stop emails from us') }}</x-button></form></div>
</x-app-layout>
