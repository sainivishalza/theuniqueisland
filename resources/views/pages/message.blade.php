<x-app-layout :title="$title">
    <div class="mx-auto max-w-xl px-4 py-16 text-center"><h1 class="text-4xl font-bold">{{ $title }}</h1><div class="gold-rule mx-auto mt-4"></div>
        <p class="mt-6">{{ $message }}</p><x-button :href="route('home')" class="mt-8">{{ __('Back to the home page') }}</x-button></div>
</x-app-layout>
