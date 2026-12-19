@php
    $site = app(\App\Settings\SiteSettings::class);
    $cur = \App\Support\Currency::current();
    $headerMenu = \App\Models\Menu::items('header', [
        ['label' => 'Buy', 'url' => route('islands.buy')], ['label' => 'Rent', 'url' => route('islands.rent')], ['label' => 'Hosts', 'url' => route('hosts.index')],
        ['label' => 'Guides', 'url' => route('guides.index')], ['label' => 'FAQ', 'url' => route('faq')],
    ]);
    $footerMenu = \App\Models\Menu::items('footer', [
        ['label' => 'Islands for sale', 'url' => route('islands.buy')], ['label' => 'Islands to rent', 'url' => route('islands.rent')], ['label' => 'Hosts', 'url' => route('hosts.index')],
        ['label' => 'Guides', 'url' => route('guides.index')], ['label' => 'About', 'url' => route('page', 'about')], ['label' => 'Contact', 'url' => route('page', 'contact')],
    ]);
    $path = '/'.ltrim(request()->path(), '/');
    $banners = \App\Models\Banner::visibleOn($path === '//' ? '/' : $path)->get();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ in_array(app()->getLocale(), config('app.rtl_locales'), true) ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) && $title ? $title.' · ' : '' }}{{ $site->site_name }}</title>
    <meta name="description" content="{{ $description ?? 'Buy or rent a private island anywhere in the world.' }}">
    <link rel="canonical" href="{{ url()->current() }}">
    @if (\App\Http\Middleware\SecurityHeaders::isPrivatePath(request()))<meta name="robots" content="noindex, nofollow">@endif
    <meta name="theme-color" content="{{ $site->color_navy }}">
    <link rel="manifest" href="/site.webmanifest">
    {{-- Languages are chosen per visitor, not by address, so only the default language is declared: telling search engines another address exists for each language would be false. --}}
    <link rel="alternate" hreflang="{{ config('app.default_locale') }}" href="{{ url()->current() }}">
    <link rel="alternate" hreflang="x-default" href="{{ url()->current() }}">
    <meta property="og:site_name" content="{{ $site->site_name }}">
    <meta property="og:title" content="{{ $title ?? $site->site_name }}">
    <meta property="og:description" content="{{ $description ?? '' }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    @php($ogImage = ($image ?? null) ?: ($site->logo ?: null))
    @if ($ogImage)<meta property="og:image" content="{{ $ogImage }}">@endif
    <meta name="twitter:card" content="summary_large_image">
    <style>:root{--c-navy:{{ $site->color_navy }};--c-teal:{{ $site->color_teal }};--c-sand:{{ $site->color_sand }};--c-gold:{{ $site->color_gold }};}[x-cloak]{display:none!important}</style>
    @isset($preload)<link rel="preload" as="image" href="{{ $preload }}" @isset($preloadSrcset) imagesrcset="{{ $preloadSrcset }}" imagesizes="(min-width: 640px) 50vw, 100vw" @endisset fetchpriority="high">@endisset
    @if ($site->favicon)<link rel="icon" href="{{ $site->favicon }}">@else<link rel="icon" type="image/svg+xml" href="/favicon.svg">@endif
    <script>try{if(localStorage.getItem('contrast')==='high')document.documentElement.classList.add('hc')}catch(e){}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
    @isset($schema)<script type="application/ld+json">{!! json_encode($schema, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>@endisset
</head>
<body hx-boost="true" hx-headers='{"X-CSRF-TOKEN": "{{ csrf_token() }}"}' x-data="{ scrolled: false, menu: false }" @scroll.window="scrolled = window.scrollY > 40">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:bg-white focus:p-3">{{ __('Skip to content') }}</a>

    <header class="fixed inset-x-0 top-0 z-40 transition-all duration-300"
            :class="{{ ($transparent ?? false) ? "scrolled ? 'bg-navy/95 py-2 shadow-lg backdrop-blur' : 'bg-transparent py-5'" : "'bg-navy py-3 shadow-lg'" }}">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-4 sm:px-6">
            <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center font-display text-xl font-semibold text-white">@if ($site->logo)<img src="{{ $site->logo }}" alt="{{ $site->site_name }}" class="h-8 w-auto">@else{{ $site->site_name }}@endif</a>
            <nav class="hidden items-center gap-7 text-sm font-medium text-white/90 md:flex" aria-label="{{ __('Main') }}">
                @foreach ($headerMenu as $item)<a href="{{ $item['url'] }}" @if (! empty($item['new_tab'])) target="_blank" rel="noopener" @endif class="hover:text-gold">{{ __($item['label']) }}</a>@endforeach
                @if (count(config('app.supported_locales')) > 1)
                    <details class="relative"><summary class="cursor-pointer list-none hover:text-gold" aria-label="Language: {{ config('app.locale_names')[app()->getLocale()] ?? app()->getLocale() }}"><svg viewBox="0 0 24 24" class="icon mr-1 align-[-3px]" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/></svg>{{ config('app.locale_names')[app()->getLocale()] ?? strtoupper(app()->getLocale()) }}</summary>
                        <div class="absolute right-0 mt-2 rounded-xl bg-white p-2 text-navy shadow-xl">@foreach (config('app.supported_locales') as $code)<a href="{{ route('locale', $code) }}" hx-boost="false" lang="{{ $code }}" hreflang="{{ $code }}" class="block rounded-lg px-4 py-1.5 hover:bg-sand {{ $code === app()->getLocale() ? 'font-bold' : '' }}">{{ config('app.locale_names')[$code] ?? strtoupper($code) }}</a>@endforeach</div></details>
                @endif
                <details class="relative"><summary class="cursor-pointer list-none hover:text-gold">{{ $cur }}</summary>
                    <div class="absolute right-0 mt-2 rounded-xl bg-white p-2 text-navy shadow-xl">
                        @foreach (\App\Support\Currency::SUPPORTED as $code)
                            <a href="{{ route('currency', $code) }}" hx-boost="false" class="block rounded-lg px-4 py-1.5 hover:bg-sand {{ $code === $cur ? 'font-bold' : '' }}">{{ $code }}</a>
                        @endforeach
                    </div></details>
                <a x-data x-show="$store.compare.slugs.length" x-cloak :href="$store.compare.url" class="hover:text-gold">Compare (<span x-text="$store.compare.slugs.length"></span>)</a>
                @auth
                    <details class="relative"><summary class="flex cursor-pointer list-none items-center gap-2 hover:text-gold"><span class="flex h-8 w-8 items-center justify-center rounded-full bg-gold font-bold text-navy">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span><span>{{ __('My account') }}</span></summary>
                        <div class="absolute right-0 mt-2 w-56 rounded-xl bg-white p-2 text-navy shadow-xl">
                            <a href="{{ route('account.index') }}" class="block rounded-lg px-4 py-2 hover:bg-sand">{{ __('My account') }}</a>
                            @if (auth()->user()->host?->status === 'approved')<a href="{{ route('host.dashboard') }}" class="block rounded-lg px-4 py-2 hover:bg-sand">{{ __('Host dashboard') }}</a>@endif
                            @if (auth()->user()->hasAnyRole(['super_admin', 'admin', 'moderator']))<a href="/admin" hx-boost="false" class="block rounded-lg px-4 py-2 hover:bg-sand">{{ __('Admin panel') }}</a>@endif
                            <form method="POST" action="{{ route('logout') }}" hx-boost="false">@csrf<button class="block w-full rounded-lg px-4 py-2 text-left hover:bg-sand">{{ __('Log out') }}</button></form>
                        </div></details>
                @else
                    <a href="{{ route('login') }}" class="hover:text-gold">{{ __('Log in') }}</a>
                @endauth
                <a href="{{ route('host.become') }}" class="btn-gold !py-2">{{ __('List your island') }}</a>
            </nav>
            <button class="grid min-h-11 min-w-11 place-items-center text-white md:hidden" @click="menu = !menu" aria-label="{{ __('Menu') }}" :aria-expanded="menu">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
        </div>
        <nav x-show="menu" x-cloak class="mt-3 grid gap-1 bg-navy px-4 pb-4 text-white md:hidden" aria-label="Mobile">
            @foreach ($headerMenu as $item)<a href="{{ $item['url'] }}" class="flex min-h-11 items-center">{{ __($item['label']) }}</a>@endforeach
            @if (count(config('app.supported_locales')) > 1)<div class="flex flex-wrap gap-x-4 gap-y-1 py-2 text-sm" aria-label="Language">@foreach (config('app.supported_locales') as $code)<a href="{{ route('locale', $code) }}" hx-boost="false" lang="{{ $code }}" class="py-1 {{ $code === app()->getLocale() ? 'font-bold text-gold' : '' }}">{{ config('app.locale_names')[$code] ?? strtoupper($code) }}</a>@endforeach</div>@endif
            @auth <a href="{{ route('account.index') }}" class="py-2">{{ __('My account') }}</a>@if (auth()->user()->host?->status === 'approved')<a href="{{ route('host.dashboard') }}" class="py-2">{{ __('Host dashboard') }}</a>@endif @if (auth()->user()->hasAnyRole(['super_admin', 'admin', 'moderator']))<a href="/admin" hx-boost="false" class="py-2">{{ __('Admin panel') }}</a>@endif @else <a href="{{ route('login') }}" class="py-2">{{ __('Log in') }}</a> @endauth
            <a href="{{ route('host.become') }}" class="btn-gold mt-2">{{ __('List your island') }}</a>
        </nav>
    </header>

    @foreach ($banners->where('position', 'top') as $b)
        <div x-data="{ show: !localStorage.getItem('banner-{{ $b->id }}') }" x-show="show" x-cloak role="region" aria-label="{{ __('Announcement') }}"
             class="relative z-30 mt-16 px-10 py-2 text-center text-sm {{ ['promo' => 'bg-gold text-navy', 'warning' => 'bg-danger text-white'][$b->style] ?? 'bg-teal-ink text-white' }}">
            <strong>{{ $b->title }}</strong> {{ $b->body }} @if ($b->link_url)<a href="{{ $b->link_url }}" class="underline">{{ __('Learn more') }}</a>@endif
            <button class="absolute right-3 top-1.5" aria-label="{{ __('Dismiss') }}" @click="localStorage.setItem('banner-{{ $b->id }}', 1); show = false">✕</button></div>
    @endforeach
    @foreach ($banners->where('position', 'popup') as $b)
        <div x-data="{ show: !localStorage.getItem('banner-{{ $b->id }}') }" x-show="show" x-cloak class="fixed inset-0 z-50 grid place-items-center bg-navy/60 p-4" role="dialog" aria-modal="true" aria-label="{{ $b->title }}">
            <div class="max-w-md rounded-2xl bg-white p-8 text-center shadow-2xl"><h2 class="text-2xl font-bold">{{ $b->title }}</h2><p class="mt-2 text-sm">{{ $b->body }}</p>
                <div class="mt-5 flex justify-center gap-3">@if ($b->link_url)<a href="{{ $b->link_url }}" class="btn-primary">{{ __('Learn more') }}</a>@endif<button class="btn-ghost" @click="localStorage.setItem('banner-{{ $b->id }}', 1); show = false">{{ __('Close') }}</button></div></div></div>
    @endforeach

    @if (session('status'))
        <div class="fixed inset-x-4 top-20 z-50 mx-auto max-w-xl rounded-xl bg-teal-ink p-4 text-white shadow-xl" role="status" x-data="{ s: true }" x-show="s" x-init="setTimeout(() => s = false, 6000)">{{ session('status') }}</div>
    @endif

    <main id="main" class="{{ ($transparent ?? false) ? '' : 'pt-20' }}">{{ $slot }}</main>

    <aside x-data x-show="$store.recent.items.length" x-cloak class="border-t border-navy/10 bg-white py-4" aria-label="{{ __('Recently viewed islands') }}"><div class="mx-auto flex max-w-7xl flex-wrap items-center gap-3 px-4 text-sm sm:px-6"><span class="font-semibold">{{ __('Recently viewed') }}</span>
        <template x-for="i in $store.recent.items" :key="i.slug"><a :href="'/island/' + i.slug" class="inline-flex min-h-11 items-center underline decoration-teal" x-text="i.title"></a></template></div></aside>
    <footer class="on-dark bg-navy text-white/80">
        <div class="mx-auto grid max-w-7xl gap-8 px-4 py-12 sm:px-6 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <p class="font-display text-2xl text-white">{{ $site->site_name }}</p>
                <p class="mt-3 max-w-xs text-sm">{{ $site->footer_text }}</p>
            </div>
            <nav class="grid gap-1 text-sm [&_a]:flex [&_a]:min-h-11 [&_a]:items-center" aria-label="{{ __('Footer') }}">@foreach ($footerMenu as $item)<a href="{{ $item['url'] }}">{{ __($item['label']) }}</a>@endforeach</nav>
            <form method="POST" action="{{ route('newsletter.subscribe') }}" hx-boost="false" class="order-last sm:col-span-2 lg:col-span-4 lg:max-w-md" aria-label="{{ __('Newsletter') }}">@csrf <x-honeypot />
                <label for="nl-email" class="text-sm font-semibold text-white">{{ __('Occasional news about new islands') }}</label>
                <div class="mt-2 flex gap-2"><input id="nl-email" name="email" type="email" required placeholder="{{ __('Your email') }}" autocomplete="email" class="field !border-white/30 !bg-white/10 text-white"><x-turnstile /><button class="btn-gold">{{ __('Subscribe') }}</button></div>
                <p class="mt-1 text-xs text-white/70">{{ __('We email you a link to confirm. Unsubscribe any time.') }}</p></form>
            <nav class="grid gap-1 text-sm [&_a]:flex [&_a]:min-h-11 [&_a]:items-center" aria-label="{{ __('Legal') }}">
                <a href="{{ route('countries.index') }}">{{ __('Countries') }}</a><a href="{{ route('faq') }}">{{ __('FAQ') }}</a><a href="{{ route('due-diligence') }}">{{ __('Buyer checklist') }}</a><a href="{{ route('market') }}">Asking prices</a>@if (\Illuminate\Support\Facades\Cache::remember('has_providers', 300, fn () => \App\Models\Provider::published()->exists()))<a href="{{ route('directory') }}">Directory</a>@endif<button type="button" x-data @click="$dispatch('cookie-settings')" class="flex min-h-11 items-center">{{ __('Cookie settings') }}</button>@if (\Illuminate\Support\Facades\Cache::remember('has_news', 300, fn () => \App\Models\Page::where('kind', 'news')->where('is_published', true)->exists()))<a href="{{ route('news.index') }}">{{ __('News') }}</a>@endif<a href="{{ route('how-we-verify') }}">{{ __('How we verify') }}</a><a href="{{ route('scam-alerts') }}">{{ __('Scam alerts') }}</a><button type="button" class="flex min-h-11 items-center text-left" x-data="{ on: document.documentElement.classList.contains('hc') }" @click="on = !on; document.documentElement.classList.toggle('hc', on); try { localStorage.setItem('contrast', on ? 'high' : 'normal') } catch (e) {}" :aria-pressed="on.toString()">{{ __('High contrast') }}</button><a href="{{ route('page', 'terms') }}">{{ __('Terms') }}</a><a href="{{ route('page', 'privacy') }}">{{ __('Privacy') }}</a>
            </nav>
        </div>
        <p class="border-t border-white/10 py-4 text-center text-xs text-white/50">&copy; {{ date('Y') }} {{ $site->site_name }} · <a href="https://www.exchangerate-api.com" rel="noopener nofollow" class="underline">{{ __('Exchange rates by ExchangeRate-API') }}</a></p>
    </footer>

    @if ($site->plausible_domain)
        <script defer data-domain="{{ $site->plausible_domain }}" src="https://plausible.io/js/script.js"></script>
    @endif
    @if ($site->analytics_id)
        {{-- Analytics is loaded only for visitors who accepted cookies (the choice is remembered in localStorage). --}}
        <script>
            if (localStorage.getItem('cookies') === 'accepted') {
                const s = document.createElement('script'); s.async = true; s.src = 'https://www.googletagmanager.com/gtag/js?id={{ $site->analytics_id }}'; document.head.appendChild(s);
                window.dataLayer = window.dataLayer || []; window.gtag = function () { dataLayer.push(arguments); };
                gtag('js', new Date()); gtag('config', '{{ $site->analytics_id }}', { anonymize_ip: true });
            }
        </script>
    @endif

    <div x-data="{ open: !localStorage.getItem('cookies'), choose: false, analytics: localStorage.getItem('cookies') === 'accepted',
                  keep(yes) { localStorage.setItem('cookies', yes ? 'accepted' : 'declined'); this.analytics = yes; this.open = false; this.choose = false } }"
         x-on:cookie-settings.window="open = true; choose = true" x-show="open" x-cloak role="dialog" aria-label="{{ __('Cookie consent') }}"
         class="fixed inset-x-4 bottom-4 z-50 mx-auto max-w-xl rounded-2xl bg-white p-5 text-navy shadow-2xl ring-1 ring-navy/10">
        <p class="text-sm">{{ $site->cookie_text }}</p>
        <div x-show="choose" class="mt-3 space-y-2 text-sm">
            <label class="flex min-h-11 items-center gap-3"><input type="checkbox" checked disabled class="h-5 w-5">{{ __('Essential (always on)') }}</label>
            <label class="flex min-h-11 items-center gap-3"><input type="checkbox" x-model="analytics" class="h-5 w-5">{{ __('Analytics') }}</label>
        </div>
        <div class="mt-3 flex flex-wrap gap-3">
            <button class="btn-primary !py-2" x-show="!choose" @click="keep(true)">{{ __('Accept') }}</button>
            <button class="btn-ghost !py-2" x-show="!choose" @click="keep(false)">{{ __('Reject non-essential') }}</button>
            <button class="btn-ghost !py-2" x-show="!choose" @click="choose = true">{{ __('Choose') }}</button>
            <button class="btn-primary !py-2" x-show="choose" @click="keep(analytics)">{{ __('Save choice') }}</button>
        </div>
    </div>
    @if ($site->whatsapp)<a href="https://wa.me/{{ preg_replace('/\D/', '', $site->whatsapp) }}" rel="noopener" target="_blank" class="no-print fixed bottom-20 end-4 z-30 inline-flex min-h-11 items-center gap-2 rounded-full bg-teal-ink px-4 text-sm font-semibold text-white shadow-xl">{{ __('Chat on WhatsApp') }}</a>@endif
</body>
</html>
