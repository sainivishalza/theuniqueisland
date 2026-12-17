@php($site = app(\App\Settings\SiteSettings::class))
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ $site->site_name }}</title>
    @isset($description)<meta name="description" content="{{ $description }}">@endisset
    <link rel="canonical" href="{{ url()->current() }}">
    <style>:root{--c-navy:{{ $site->color_navy }};--c-teal:{{ $site->color_teal }};--c-sand:{{ $site->color_sand }};--c-gold:{{ $site->color_gold }};}</style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body hx-boost="true" x-data="{ scrolled: false }" @scroll.window="scrolled = window.scrollY > 40">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:bg-white focus:p-3">Skip to content</a>

    <header class="fixed inset-x-0 top-0 z-40 transition-all duration-300"
            :class="scrolled ? 'bg-navy/95 py-2 shadow-lg backdrop-blur' : 'bg-transparent py-5'">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-4 sm:px-6">
            <a href="{{ url('/') }}" class="font-display text-xl font-bold text-white">{{ $site->site_name }}</a>
            <nav class="hidden items-center gap-8 text-sm font-medium text-white/90 md:flex" aria-label="Main">
                <a href="#" class="hover:text-gold">Buy</a>
                <a href="#" class="hover:text-gold">Rent</a>
                <a href="#" class="hover:text-gold">Guides</a>
                <a href="#" class="btn-gold !py-2">List your island</a>
            </nav>
        </div>
    </header>

    <main id="main">{{ $slot }}</main>

    <footer class="bg-navy text-white/80">
        <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6">
            <p class="font-display text-2xl text-white">{{ $site->site_name }}</p>
            <div class="gold-rule my-4"></div>
            <p class="max-w-xl text-sm">{{ $site->footer_text }}</p>
            <p class="mt-8 text-xs text-white/50">&copy; {{ date('Y') }} {{ $site->site_name }}</p>
        </div>
    </footer>

    <div x-data="{ open: !localStorage.getItem('cookies') }" x-show="open" x-cloak
         class="fixed inset-x-4 bottom-4 z-50 mx-auto max-w-xl rounded-2xl bg-white p-5 shadow-2xl ring-1 ring-navy/10">
        <p class="text-sm">{{ $site->cookie_text }}</p>
        <div class="mt-3 flex gap-3">
            <button class="btn-primary !py-2" @click="localStorage.setItem('cookies','accepted'); open=false">Accept</button>
            <button class="btn-ghost !py-2" @click="localStorage.setItem('cookies','declined'); open=false">Decline</button>
        </div>
    </div>
</body>
</html>
