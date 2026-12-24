{{-- Shared shell for the signed-in user and host areas: navy sidebar on desktop, scrolling tab bar on phones. --}}
@props(['title'])
@php
    $user = auth()->user();
    $groups = ['My account' => [
        ['account.index', 'Overview', 'M3 12l9-8 9 8M5 10v10h14V10'],
        ['favourites.index', 'Favourites', 'M12 20s-7-4.6-9-9c-1.2-3 .8-6 4-6 2 0 3.6 1 5 3 1.4-2 3-3 5-3 3.2 0 5.2 3 4 6-2 4.400-9 9-9 9z'],
        ['documents.index', 'Documents', 'M7 3h7l5 5v13H7zM14 3v5h5M9 13h6M9 17h6'],
        ['searches.index', 'Saved searches', 'M11 4a7 7 0 1 1 0 14 7 7 0 0 1 0-14zM20 20l-4-4'],
        ['account.enquiries', 'My enquiries', 'M4 5h16v12H8l-4 4z'],
        ['account.assistant', 'Ask us', 'M12 3a9 9 0 1 1-4.500 16.800L3 21l1.200-4.500A9 9 0 0 1 12 3z'],
        ['deals.index', 'Deal chats', 'M7 8h10M7 12h6M4 5h16v12H9l-5 4z'],
        ['account.profile', 'Profile', 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21c1.500-4 4.500-6 8-6s6.500 2 8 6'],
        ['security.show', 'Security', 'M12 3l8 3v6c0 5-3.500 8-8 9-4.500-1-8-4-8-9V6z'],
    ]];
    if ($user->host?->status === 'approved') {
        $groups['Hosting'] = [
            ['host.dashboard', 'Dashboard', 'M4 4h7v7H4zM13 4h7v4h-7zM13 10h7v10h-7zM4 13h7v7H4z'],
            ['host.enquiries', 'Enquiries', 'M4 5h16v14H4zM4 7l8 6 8-6'],
            ['host.questions', 'Questions', 'M9 9a3 3 0 1 1 4 2.800c-.700.300-1 .900-1 1.700M12 17h.010M12 3a9 9 0 1 1 0 18 9 9 0 0 1 0-18z'],
            ['host.plan', 'Plan', 'M12 3l2.700 5.600 6 .900-4.400 4.300 1 6-5.300-2.800-5.300 2.800 1-6L3.300 9.500l6-.900z'],
            ['host.import', 'Import', 'M12 15V4M8 8l4-4 4 4M4 15v5h16v-5'],
        ];
    }
    if ($user->hasRole('partner') && $user->provider?->is_published) {
        $groups['Partner firm'] = [['partner.dashboard', 'My deals', 'M4 7h16v12H4zM9 7V5h6v2']];
    }
    $photo = $user->host?->photoUrl();
@endphp
<x-app-layout :title="$title">
    <div class="panel-shell">
        <aside class="panel-side" aria-label="{{ __('Your area') }}">
            <div class="panel-who">
                @if ($photo)<img src="{{ $photo }}" alt="" class="h-12 w-12 rounded-full object-cover">@else<span class="panel-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>@endif
                <span class="min-w-0"><span class="block truncate font-semibold">{{ $user->name }}</span><span class="block truncate text-xs text-white/70">{{ $user->email }}</span></span>
            </div>
            <nav class="panel-nav" x-data x-init="$el.scrollLeft = ($el.querySelector('[aria-current]')?.offsetLeft ?? 0) - 16">
                @foreach ($groups as $heading => $links)
                    <p class="panel-heading">{{ __($heading) }}</p>
                    @foreach ($links as [$route, $label, $icon])
                        <a href="{{ route($route) }}" class="panel-link" @if (request()->routeIs($route)) aria-current="page" @endif><svg viewBox="0 0 24 24" class="h-5 w-5 shrink-0 fill-none stroke-current" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icon }}"/></svg>{{ __($label) }}</a>
                    @endforeach
                @endforeach
                @if ($user->hasAnyRole(['super_admin', 'admin', 'moderator']))<a href="/admin" hx-boost="false" class="panel-link panel-admin">{{ __('Admin panel →') }}</a>@endif
                @unless ($user->host)<a href="{{ route('host.become') }}" class="panel-link panel-admin">{{ __('Become a host →') }}</a>@endunless
            </nav>
        </aside>
        <div class="panel-main">{{ $slot }}</div>
    </div>
</x-app-layout>
