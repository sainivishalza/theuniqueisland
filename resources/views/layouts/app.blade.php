@php
    $site = app(\App\Settings\SiteSettings::class);
    $cur = \App\Support\Currency::current();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) && $title ? $title.' · ' : '' }}{{ $site->site_name }}</title>
    <meta name="description" content="{{ $description ?? 'Buy or rent a private island anywhere in the world.' }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:site_name" content="{{ $site->site_name }}">
    <meta property="og:title" content="{{ $title ?? $site->site_name }}">
    <meta property="og:description" content="{{ $description ?? '' }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    @isset($image)<meta property="og:image" content="{{ $image }}">@endisset
    <meta name="twitter:card" content="summary_large_image">
    <style>:root{--c-navy:{{ $site->color_navy }};--c-teal:{{ $site->color_teal }};--c-sand:{{ $site->color_sand }};--c-gold:{{ $site->color_gold }};}[x-cloak]{display:none!important}</style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @isset($schema)<script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>@endisset
</head>
<body hx-boost="true" hx-headers='{"X-CSRF-TOKEN": "{{ csrf_token() }}"}' x-data="{ scrolled: false, menu: false }" @scroll.window="scrolled = window.scrollY > 40">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:bg-white focus:p-3">Skip to content</a>

    <header class="fixed inset-x-0 top-0 z-40 transition-all duration-300"
            :class="{{ ($transparent ?? false) ? "scrolled ? 'bg-navy/95 py-2 shadow-lg backdrop-blur' : 'bg-transparent py-5'" : "'bg-navy py-3 shadow-lg'" }}">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-4 sm:px-6">
            <a href="{{ route('home') }}" class="font-display text-xl font-bold text-white">{{ $site->site_name }}</a>
            <nav class="hidden items-center gap-7 text-sm font-medium text-white/90 md:flex" aria-label="Main">
                <a href="{{ route('islands.buy') }}" class="hover:text-gold">Buy</a>
                <a href="{{ route('islands.rent') }}" class="hover:text-gold">Rent</a>
                <a href="{{ route('hosts.index') }}" class="hover:text-gold">Hosts</a>
                <a href="{{ route('guides.index') }}" class="hover:text-gold">Guides</a>
                <a href="{{ route('faq') }}" class="hover:text-gold">FAQ</a>
                @if (count(config('app.supported_locales')) > 1)
                    <details class="relative"><summary class="cursor-pointer list-none hover:text-gold">{{ strtoupper(app()->getLocale()) }}</summary>
                        <div class="absolute right-0 mt-2 rounded-xl bg-white p-2 text-navy shadow-xl">@foreach (config('app.supported_locales') as $code)<a href="{{ route('locale', $code) }}" hx-boost="false" class="block rounded-lg px-4 py-1.5 hover:bg-sand">{{ strtoupper($code) }}</a>@endforeach</div></details>
                @endif
                <details class="relative"><summary class="cursor-pointer list-none hover:text-gold">{{ $cur }}</summary>
                    <div class="absolute right-0 mt-2 rounded-xl bg-white p-2 text-navy shadow-xl">
                        @foreach (\App\Support\Currency::SUPPORTED as $code)
                            <a href="{{ route('currency', $code) }}" hx-boost="false" class="block rounded-lg px-4 py-1.5 hover:bg-sand {{ $code === $cur ? 'font-bold' : '' }}">{{ $code }}</a>
                        @endforeach
                    </div></details>
                <a x-data x-show="$store.compare.slugs.length" x-cloak :href="$store.compare.url" class="hover:text-gold">Compare (<span x-text="$store.compare.slugs.length"></span>)</a>
                @auth
                    @if (auth()->user()->host?->status === 'approved')<a href="{{ route('host.dashboard') }}" class="hover:text-gold">Host</a>@endif
                    <a href="{{ route('account.index') }}" class="hover:text-gold">Account</a>
                    <form method="POST" action="{{ route('logout') }}" hx-boost="false">@csrf<button class="hover:text-gold">Log out</button></form>
                @else
                    <a href="{{ route('login') }}" class="hover:text-gold">Log in</a>
                @endauth
                <a href="{{ route('host.become') }}" class="btn-gold !py-2">List your island</a>
            </nav>
            <button class="text-white md:hidden" @click="menu = !menu" aria-label="Menu" :aria-expanded="menu">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
        </div>
        <nav x-show="menu" x-cloak class="mt-3 grid gap-1 bg-navy px-4 pb-4 text-white md:hidden" aria-label="Mobile">
            <a href="{{ route('islands.buy') }}" class="py-2">Buy</a><a href="{{ route('islands.rent') }}" class="py-2">Rent</a>
            <a href="{{ route('hosts.index') }}" class="py-2">Hosts</a><a href="{{ route('faq') }}" class="py-2">FAQ</a>
            @auth <a href="{{ route('account.index') }}" class="py-2">Account</a> @else <a href="{{ route('login') }}" class="py-2">Log in</a> @endauth
            <a href="{{ route('host.become') }}" class="btn-gold mt-2">List your island</a>
        </nav>
    </header>

    @if (session('status'))
        <div class="fixed inset-x-4 top-20 z-50 mx-auto max-w-xl rounded-xl bg-teal p-4 text-white shadow-xl" role="status" x-data="{ s: true }" x-show="s" x-init="setTimeout(() => s = false, 6000)">{{ session('status') }}</div>
    @endif

    <main id="main" class="{{ ($transparent ?? false) ? '' : 'pt-20' }}">{{ $slot }}</main>

    <footer class="bg-navy text-white/80">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 md:grid-cols-3">
            <div>
                <p class="font-display text-2xl text-white">{{ $site->site_name }}</p>
                <div class="gold-rule my-4"></div>
                <p class="text-sm">{{ $site->footer_text }}</p>
            </div>
            <nav class="grid gap-2 text-sm" aria-label="Footer">
                <a href="{{ route('islands.buy') }}">Islands for sale</a><a href="{{ route('islands.rent') }}">Islands to rent</a>
                <a href="{{ route('hosts.index') }}">Hosts</a><a href="{{ route('guides.index') }}">Guides</a><a href="{{ route('page', 'about') }}">About</a><a href="{{ route('page', 'contact') }}">Contact</a>
            </nav>
            <nav class="grid gap-2 text-sm" aria-label="Legal">
                <a href="{{ route('faq') }}">FAQ</a><a href="{{ route('page', 'terms') }}">Terms</a><a href="{{ route('page', 'privacy') }}">Privacy</a>
            </nav>
        </div>
        <p class="border-t border-white/10 py-4 text-center text-xs text-white/50">&copy; {{ date('Y') }} {{ $site->site_name }}</p>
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
