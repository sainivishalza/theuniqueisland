@php
    $site = app(\App\Settings\SiteSettings::class);
    $panels = app(\App\Settings\PanelSettings::class);
    $cur = \App\Support\Currency::current();
    $headerMenu = \App\Models\Menu::items('header', [
        ['label' => 'Buy', 'url' => route('islands.buy')], ['label' => 'Rent', 'url' => route('islands.rent')], ['label' => 'Hosts', 'url' => route('hosts.index')],
        ['label' => 'Guides', 'url' => route('guides.index')], ['label' => 'FAQ', 'url' => route('faq')],
    ]);
    $footerMenu = \App\Models\Menu::items('footer', [
        ['label' => 'Islands for sale', 'url' => '/buy'], ['label' => 'Islands to rent', 'url' => '/rent'],
        ['label' => 'Hosts', 'url' => '/hosts'], ['label' => 'Guides', 'url' => '/guides'], ['label' => 'About', 'url' => '/about'],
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
    @if ($site->google_verification)<meta name="google-site-verification" content="{{ $site->google_verification }}">@endif
    @if ($site->bing_verification)<meta name="msvalidate.01" content="{{ $site->bing_verification }}">@endif
    <title>{{ isset($title) && $title ? (mb_strlen($title.' · '.$site->site_name) <= 70 ? $title.' · '.$site->site_name : $title) : $site->site_name }}</title>
    <meta name="description" content="{{ $description ?? 'Buy or rent a private island anywhere in the world.' }}">
    @php $lang = in_array(request()->query('lang'), config('app.supported_locales'), true) && request()->query('lang') !== 'en' ? request()->query('lang') : null; @endphp
    @php $address = \App\Support\Seo\PageAddress::base(request()); $canonical = \App\Support\Seo\PageAddress::in($address, $lang); @endphp
    <link rel="canonical" href="{{ $canonical }}">
    @if (\App\Http\Middleware\SecurityHeaders::isPrivatePath(request()))<meta name="robots" content="noindex, nofollow">@endif
    <meta name="theme-color" content="{{ $site->color_navy }}">
    <link rel="manifest" href="/site.webmanifest">
    {{-- Each language has its own address (?lang=es); the plain address is English for search engines. --}}
    @foreach (config('app.supported_locales') as $code)<link rel="alternate" hreflang="{{ \App\Support\Seo\PageAddress::hreflang($code) }}" href="{{ \App\Support\Seo\PageAddress::in($address, $code) }}">
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ $address }}">
    <meta property="og:site_name" content="{{ $site->site_name }}">
    <meta property="og:title" content="{{ $title ?? $site->site_name }}">
    <meta property="og:description" content="{{ $description ?? '' }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ $canonical }}">
    @php $ogImage = ($image ?? null) ?: ($site->logo ?: null); @endphp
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
    <a href="#main" class="absolute start-2 top-2 z-50 -translate-y-24 rounded-lg bg-white p-3 text-navy shadow-lg focus:translate-y-0">{{ __('Skip to content') }}</a>

    <header class="fixed inset-x-0 top-0 z-40 transition-all duration-300"
            :class="{{ ($transparent ?? false) ? "scrolled ? 'bg-navy/95 py-2 shadow-lg backdrop-blur' : 'bg-transparent py-5'" : "'bg-navy py-3 shadow-lg'" }}">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-4 sm:px-6">
            <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center font-display text-xl font-semibold text-white">@if ($site->logo)<img src="{{ $site->logo }}" alt="{{ $site->site_name }}" class="h-8 w-auto">@else{{ $site->site_name }}@endif</a>
            <nav class="hidden items-center gap-7 text-sm font-medium text-white/90 md:flex" aria-label="{{ __('Main') }}">
                @foreach ($headerMenu as $item)<a href="{{ $item['url'] }}" @if (! empty($item['new_tab'])) target="_blank" rel="noopener" @endif class="hover:text-gold">{{ __($item['label']) }}</a>@endforeach
                @if (count(config('app.supported_locales')) > 1)
                    <details class="relative"><summary class="cursor-pointer list-none hover:text-gold" aria-label="Language: {{ config('app.locale_names')[app()->getLocale()] ?? app()->getLocale() }}"><svg viewBox="0 0 24 24" class="icon mr-1 align-[-3px]" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/></svg>{{ config('app.locale_names')[app()->getLocale()] ?? strtoupper(app()->getLocale()) }}</summary>
                        <div class="absolute end-0 z-40 mt-2 min-w-44 rounded-xl bg-white p-2 text-navy shadow-xl ring-1 ring-navy/10">@foreach (config('app.supported_locales') as $code)<a href="{{ route('locale', $code) }}" rel="nofollow" hx-boost="false" lang="{{ $code }}" hreflang="{{ $code }}" @if ($code === app()->getLocale()) aria-current="true" @endif class="flex items-center justify-between gap-4 rounded-lg px-4 py-2 hover:bg-sand {{ $code === app()->getLocale() ? 'font-semibold' : '' }}">{{ config('app.locale_names')[$code] ?? strtoupper($code) }}@if ($code === app()->getLocale())<span aria-hidden="true" class="text-teal-ink">✓</span>@endif</a>@endforeach</div></details>
                @endif
                <details class="relative"><summary class="cursor-pointer list-none hover:text-gold">{{ $cur }}</summary>
                    <div class="absolute end-0 mt-2 rounded-xl bg-white p-2 text-navy shadow-xl">
                        @foreach (\App\Support\Currency::SUPPORTED as $code)
                            <a href="{{ route('currency', $code) }}" hx-boost="false" class="block rounded-lg px-4 py-1.5 hover:bg-sand {{ $code === $cur ? 'font-bold' : '' }}">{{ $code }}</a>
                        @endforeach
                            <p class="mt-1 flex gap-3 border-t border-navy/10 px-4 pt-2">@foreach (\App\Support\Area::UNITS as $unit)<a href="{{ route('units', $unit) }}" hx-boost="false" class="{{ $unit === \App\Support\Area::current() ? 'font-bold' : '' }}">{{ $unit }}</a>@endforeach</p>
                    </div></details>
                <a x-data x-show="$store.compare.slugs.length" x-cloak :href="$store.compare.url" class="hover:text-gold">Compare (<span x-text="$store.compare.slugs.length"></span>)</a>
                @auth
                    <details class="relative"><summary class="flex cursor-pointer list-none items-center gap-2 hover:text-gold"><span class="flex h-8 w-8 items-center justify-center rounded-full bg-gold font-bold text-navy">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span><span>{{ __('My account') }}</span></summary>
                        <div class="absolute end-0 mt-2 w-56 rounded-xl bg-white p-2 text-navy shadow-xl">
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
            @if (count(config('app.supported_locales')) > 1)<div class="flex flex-wrap gap-x-4 gap-y-1 py-2 text-sm" aria-label="Language">@foreach (config('app.supported_locales') as $code)<a href="{{ route('locale', $code) }}" rel="nofollow" hx-boost="false" lang="{{ $code }}" class="py-1 {{ $code === app()->getLocale() ? 'font-bold text-gold' : '' }}">{{ config('app.locale_names')[$code] ?? strtoupper($code) }}</a>@endforeach</div>@endif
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
    @php
        $hasNews = \Illuminate\Support\Facades\Cache::remember('has_news', 300, fn () => \App\Models\Page::where('kind', 'news')->where('is_published', true)->exists());
        $hasProviders = \Illuminate\Support\Facades\Cache::remember('has_providers', 300, fn () => \App\Models\Provider::published()->exists());
        $link = fn (string $label, string $url) => ['label' => $label, 'url' => $url];
        // Each column is a menu the admin can edit (Admin → Content → Menus). These are the links until one is saved.
        $footerColumns = [
            'Explore' => $footerMenu,
            'Buy with care' => \App\Models\Menu::items('footer_safety', array_values(array_filter([
                $link('How we verify', '/how-we-verify'), $link('Buyer checklist', '/due-diligence'), $link('Can foreigners buy an island?', '/guides/can-foreigners-buy-an-island'), $link('Scam alerts', '/scam-alerts'),
                $link('Find my island', '/find-my-island'), $panels->buyer_guide_pdf ? $link('Free buying guide', '/buyer-guide') : null, $link('Plan a viewing trip', '/trip-planner'), $link('Cost calculator', '/cost-calculator'), $link('Asking prices', '/market'), $link('Price changes', '/price-changes'), $link('Island wanted', '/wanted'), $link('Rental calculator', '/rental-calculator'), $link('For investors', '/investors'),
            ]))),
            'For hosts' => \App\Models\Menu::items('footer_hosts', [$link('Become a host', '/host/become'), $link('How to list', '/how-to-list'), $link('What is my island worth?', '/island-value'), $link('Plans', '/plans'), $link('Log in', '/login')]),
            'Company' => \App\Models\Menu::items('footer_company', array_values(array_filter([
                $link('Contact', '/contact'), $link('Countries', '/countries'), $link('FAQ', '/faq'),
                $hasNews ? $link('News', '/news') : null, $hasProviders ? $link('Directory', '/directory') : null, $link('Press', '/press'), $panels->live_qa ? $link('Live Q&A', '/live-qa') : null,
                $link('Island market report', '/market/report'), $link('Island packages', '/packages'), $link('Weddings and retreats', '/island-events'), $link('Residency by investment', '/residency-by-investment'),
                app(\App\Settings\IntegrationSettings::class)->whatsapp_broadcast ? $link('New islands on WhatsApp', '/whatsapp-alerts') : null,
            ]))),
        ];
        $social = array_filter(['Facebook' => $site->facebook, 'Instagram' => $site->instagram, 'YouTube' => $site->youtube]);
    @endphp
    <footer class="on-dark bg-navy text-white/80">
        <div class="mx-auto grid max-w-7xl grid-cols-1 gap-10 px-4 py-12 sm:px-6 lg:grid-cols-12">
            <div class="lg:col-span-5">
                <p class="font-display text-2xl text-white">{{ $site->site_name }}</p>
                <p class="mt-2 max-w-sm text-sm">{{ __($site->footer_text) }}</p>
                <form method="POST" action="{{ route('newsletter.subscribe') }}" hx-boost="false" class="mt-6 max-w-md rounded-2xl bg-white/5 p-5 ring-1 ring-white/10" aria-label="{{ __('Newsletter') }}">@csrf <x-honeypot />
                    <label for="nl-email" class="text-sm font-semibold text-white">{{ __('Occasional news about new islands') }}</label>
                    <div class="mt-2 flex gap-2"><input id="nl-email" name="email" type="email" required placeholder="{{ __('Your email') }}" autocomplete="email" class="field min-h-11 min-w-0 flex-1 !border-white/30 !bg-white/10 text-white placeholder:text-white/70"><button class="btn-gold shrink-0">{{ __('Subscribe') }}</button></div>
                    <x-turnstile />
                    <p class="mt-2 text-xs text-white/70">{{ __('We email you a link to confirm. Unsubscribe any time.') }}</p></form>
                @php $pushKey = rescue(fn () => app(\App\Support\BrowserPush::class)->ready() ? app(\App\Settings\IntegrationSettings::class)->push_public_key : null, null, false); @endphp
                @if ($pushKey)
                    {{-- Only shown where the browser can take notifications; asks the browser's own permission first. --}}
                    <div class="mt-4 max-w-md" x-cloak x-data="{ ok: 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window, state: (window.Notification && Notification.permission === 'granted') ? 'maybe' : 'off',
                        key(b) { const p = '='.repeat((4 - b.length % 4) % 4); const s = atob((b + p).replace(/-/g, '+').replace(/_/g, '/')); return Uint8Array.from([...s].map(c => c.charCodeAt(0))); },
                        async on() { try { if (await Notification.requestPermission() !== 'granted') { this.state = 'denied'; return; } const reg = await navigator.serviceWorker.ready; const sub = await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: this.key(@js($pushKey)) });
                            await fetch(@js(route('push.subscribe')), { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' }, body: JSON.stringify(sub) }); this.state = 'on'; } catch (e) { this.state = 'error'; } } }" x-show="ok">
                        <button type="button" class="btn-ghost !border-white/30 !text-white" x-show="state !== 'on'" @click="on()">{{ __('Tell me about new islands in this browser') }}</button>
                        <p class="text-xs text-white/70" x-show="state === 'on'" role="status">{{ __('Done. Your browser will show a notice when a new island is listed. You can turn it off in your browser settings.') }}</p>
                        <p class="text-xs text-white/70" x-show="state === 'denied' || state === 'error'" role="status">{{ __('Your browser did not allow notifications. You can change that in its settings.') }}</p>
                    </div>
                @endif
            </div>
            <div class="grid grid-cols-2 gap-x-6 gap-y-8 sm:grid-cols-4 lg:col-span-7">
                @foreach ($footerColumns as $heading => $links)
                    <nav aria-label="{{ __($heading) }}"><p class="text-sm font-semibold text-gold">{{ __($heading) }}</p>
                        <ul class="mt-3 text-sm">@foreach ($links as $item)<li><a href="{{ $item['url'] }}" class="inline-flex min-h-11 items-center hover:text-white hover:underline lg:min-h-9" @if (! empty($item['new_tab'])) target="_blank" rel="noopener" @endif>{{ __($item['label']) }}</a></li>@endforeach</ul></nav>
                @endforeach
            </div>
        </div>
        <div class="border-t border-white/15">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-x-6 gap-y-1 px-4 py-3 text-xs text-white/70 sm:px-6 [&_a]:inline-flex [&_a]:min-h-11 [&_a]:items-center [&_button]:min-h-11">
                <p>&copy; {{ date('Y') }} {{ $site->site_name }}</p>
                <p class="flex flex-wrap items-center gap-x-5">
                    <a href="{{ url('/terms') }}">{{ __('Terms') }}</a><a href="{{ url('/privacy') }}">{{ __('Privacy') }}</a>
                    <button type="button" x-data @click="$dispatch('cookie-settings')">{{ __('Cookie settings') }}</button>
                    <button type="button" x-data="{ on: document.documentElement.classList.contains('hc') }" @click="on = !on; document.documentElement.classList.toggle('hc', on); try { localStorage.setItem('contrast', on ? 'high' : 'normal') } catch (e) {}" :aria-pressed="on.toString()">{{ __('High contrast') }}</button>
                    @foreach ($social as $name => $url)<a href="{{ $url }}" target="_blank" rel="noopener">{{ $name }}</a>@endforeach
                </p>
                <p><a href="https://www.exchangerate-api.com" rel="noopener nofollow" class="underline">{{ __('Exchange rates by ExchangeRate-API') }}</a> · <a href="https://www.geonames.org" rel="noopener nofollow" class="underline">GeoNames (CC BY 4.0)</a></p>
            </div>
        </div>
    </footer>
    <a href="/members-archive" rel="nofollow" tabindex="-1" aria-hidden="true" class="hidden" hx-boost="false"></a>

    @if ($site->plausible_domain && ! request()->is('broker/*', 'deal/*'))
        <script defer data-domain="{{ $site->plausible_domain }}" src="https://plausible.io/js/script.js"></script>
    @endif
    @if ($site->analytics_id && ! request()->is('broker/*', 'deal/*'))
        {{-- Analytics is loaded only for visitors who accepted cookies (the choice is remembered in localStorage). --}}
        <script>
            if (localStorage.getItem('cookies') === 'accepted') {
                const s = document.createElement('script'); s.async = true; s.src = 'https://www.googletagmanager.com/gtag/js?id={{ $site->analytics_id }}'; document.head.appendChild(s);
                window.dataLayer = window.dataLayer || []; window.gtag = function () { dataLayer.push(arguments); };
                gtag('js', new Date()); gtag('config', '{{ $site->analytics_id }}', { anonymize_ip: true });
            }
        </script>
    @endif

    @php($clarity = rescue(fn () => app(\App\Settings\IntegrationSettings::class)->clarity_id, null, false))
    @if ($clarity && preg_match('/^[a-z0-9]+$/i', $clarity) && ! request()->is('broker/*', 'deal/*', 'account*', 'partner*', 'host*'))
        {{-- Microsoft Clarity heatmaps, loaded only for visitors who accepted analytics cookies, and never on private pages. --}}
        <script>
            if (localStorage.getItem('cookies') === 'accepted') {
                (function (c, l, a, r, i) { c[a] = c[a] || function () { (c[a].q = c[a].q || []).push(arguments) }; const t = l.createElement(r); t.async = 1; t.src = 'https://www.clarity.ms/tag/' + i; l.head.appendChild(t); })(window, document, 'clarity', 'script', @js($clarity));
            }
        </script>
    @endif

    <div x-data="{ open: !localStorage.getItem('cookies'), choose: false, analytics: localStorage.getItem('cookies') === 'accepted',
                  keep(yes) { localStorage.setItem('cookies', yes ? 'accepted' : 'declined'); this.analytics = yes; this.open = false; this.choose = false } }"
         x-on:cookie-settings.window="open = true; choose = true" x-show="open" x-cloak role="dialog" aria-label="{{ __('Cookie consent') }}"
         class="fixed inset-x-3 bottom-3 z-50 mx-auto max-w-xl rounded-2xl bg-white p-4 text-navy shadow-2xl ring-1 ring-navy/10 sm:inset-x-4 sm:bottom-4 sm:p-5">
        <p class="text-xs sm:text-sm">{{ __($site->cookie_text) }}</p>
        <div x-show="choose" class="mt-3 space-y-2 text-sm">
            <label class="flex min-h-11 items-center gap-3"><input type="checkbox" checked disabled class="h-5 w-5">{{ __('Essential (always on)') }}</label>
            <label class="flex min-h-11 items-center gap-3"><input type="checkbox" x-model="analytics" class="h-5 w-5">{{ __('Analytics') }}</label>
        </div>
        <div class="mt-3 grid grid-cols-2 items-center gap-2 sm:flex sm:flex-wrap sm:gap-3">
            <button class="btn-primary !py-2" x-show="!choose" @click="keep(true)">{{ __('Accept') }}</button>
            <button class="btn-ghost !py-2" x-show="!choose" @click="keep(false)">{{ __('Reject non-essential') }}</button>
            <button class="col-span-2 min-h-11 text-center text-sm font-semibold underline sm:col-span-1" x-show="!choose" @click="choose = true">{{ __('Choose') }}</button>
            <button class="btn-primary !py-2" x-show="choose" @click="keep(analytics)">{{ __('Save choice') }}</button>
        </div>
    </div>
    {{-- One corner for both ways to reach us: the chat box and WhatsApp, as two round icons. --}}
    <div class="no-print fixed bottom-20 end-4 z-40 flex items-center gap-3">
        @if (\App\Support\Agent\ChatBox::shown())
            @include('agent.chat')
        @endif
        @guest<a x-data x-cloak x-show="$store.saved.slugs.length" :href="$store.saved.url" hx-boost="false" data-saved-link class="flex h-12 items-center gap-2 rounded-full bg-white px-4 text-sm font-semibold text-navy shadow-lg ring-1 ring-navy/10"><svg class="h-5 w-5 fill-danger text-danger sm:hidden" aria-hidden="true" viewBox="0 0 24 24"><path d="M12 21s-7-4.4-9.5-9A5.5 5.5 0 0 1 12 6a5.5 5.5 0 0 1 9.5 6c-2.5 4.6-9.5 9-9.5 9z"/></svg><span class="max-sm:sr-only">{{ __('Saved islands') }}</span> <span class="tabular-nums" x-text="$store.saved.slugs.length"></span></a>@endguest
        @if ($site->whatsapp)<a href="https://wa.me/{{ preg_replace('/\D/', '', $site->whatsapp) }}" rel="noopener" target="_blank" aria-label="{{ __('Chat on WhatsApp') }}" title="{{ __('Chat on WhatsApp') }}" class="{{ request()->routeIs('islands.show') ? 'max-lg:!hidden ' : '' }}inline-flex h-12 w-12 items-center justify-center rounded-full bg-teal-ink text-white shadow-xl"><svg class="h-6 w-6 fill-none" aria-hidden="true" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M21 12a9 9 0 0 1-13.4 7.9L3 21l1.1-4.6A9 9 0 1 1 21 12z"/><path d="M9 8.5c-.3 3.5 3 6.8 6.5 6.5l.7-1.6-2-1-.8.9c-1-.4-2-1.4-2.4-2.4l.9-.8-1-2z"/></svg></a>@endif
    </div>
    @if (session()->has('impersonator'))
        <form method="POST" action="{{ route('impersonate.stop') }}" hx-boost="false" class="fixed bottom-4 left-4 z-[60] flex items-center gap-3 rounded-xl bg-navy px-4 py-3 text-sm text-white shadow-xl">@csrf
            <span>Viewing as {{ auth()->user()?->name }}. Changes are off.</span><button class="rounded-lg bg-white px-3 py-1 font-semibold text-navy">Back to admin</button></form>
    @endif
</body>
</html>
