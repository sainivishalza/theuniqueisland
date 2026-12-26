<x-panel title="{{ __('Host dashboard') }}">
    <div class="panel-page max-w-7xl">
        <div class="panel-hero flex flex-wrap items-end justify-between gap-4"><div><p class="text-xs uppercase tracking-[0.25em] text-gold">{{ __('Hosting') }}</p><h1>{{ __('Host dashboard') }}</h1>
            <p class="mt-2 text-sm">{{ $host->display_name }} <x-badge>{{ __(':name plan', ['name' => app(\App\Actions\Plans\PlanLimits::class)->planFor($host)->name]) }}</x-badge> @if ($host->verified_at)<x-badge class="!bg-teal-ink !text-white">{{ __('Verified') }}</x-badge>@endif</p></div>
            <form method="POST" action="{{ route('host.islands.create') }}">@csrf<button class="btn-gold">{{ __('+ Add an island') }}</button></form></div>
        @if (session('status'))<p class="mt-4 alert alert-success">{{ session('status') }}</p>@endif

        @if (in_array(false, $checklist, true))
            <section class="mt-8 card p-5" aria-label="{{ __('Getting started') }}"><h2 class="text-lg font-semibold">{{ __('Getting started') }}</h2>
                <ul class="mt-2 space-y-1 text-sm">@foreach ($checklist as $step => $done)<li class="flex items-center gap-2"><span aria-hidden="true">{{ $done ? '✓' : '○' }}</span><span class="{{ $done ? 'text-navy/60 line-through' : 'font-medium' }}">{{ $step }}</span></li>@endforeach</ul></section>
        @endif

        <section class="mt-8 card flex flex-wrap items-center gap-4 p-5 text-sm" aria-label="{{ __('Your photo') }}">
            @if ($host->photoUrl())<img src="{{ $host->photoUrl() }}" alt="{{ $host->display_name }}" width="80" height="80" class="h-20 w-20 rounded-full object-cover">@endif
            <div><h2 class="text-lg font-semibold">{{ __('Your public photo') }}</h2><p class="text-navy/70">{{ __('Visitors see it on your profile and listings. JPG, PNG or WebP, at least 200 x 200, up to 5 MB. Never upload your ID here.') }}</p>
                @error('photo')<p class="mt-2 alert alert-error">{{ $message }}</p>@enderror
                <form method="POST" action="{{ route('host.photo.store') }}" enctype="multipart/form-data" class="mt-2 flex flex-wrap gap-2" hx-boost="false">@csrf<input type="file" name="photo" required accept="image/jpeg,image/png,image/webp" class="field" aria-label="{{ __('Photo') }}"><button class="btn-primary">{{ __('Save photo') }}</button></form>
                @if ($host->photoUrl())<form method="POST" action="{{ route('host.photo.destroy') }}" class="mt-2" hx-boost="false">@csrf @method('DELETE')<button class="underline">{{ __('Remove photo') }}</button></form>@endif</div></section>

        <section class="mt-8 card p-5 text-sm" aria-label="{{ __('Invite other hosts') }}"><h2 class="text-lg font-semibold">{{ __('Invite another island owner') }}</h2>
            <p class="mt-1 text-navy/70">{{ __('Share this link. When they apply through it we note that you sent them (:total so far, :approved approved).', ['total' => $referral['total'], 'approved' => $referral['approved']]) }}</p>
            <p class="mt-2 break-all rounded-xl bg-sand p-3"><code>{{ $referral['url'] }}</code></p></section>

        @if ($buyerLinks->isNotEmpty())
            <section class="mt-8 card p-5 text-sm" aria-label="{{ __('Buyer links for your listings') }}"><h2 class="text-lg font-semibold">{{ __('Buyer links for your listings') }}</h2>
                <p class="mt-1 text-navy/70">{{ __('Send these to your own buyers. Enquiries through them are marked as yours.') }}</p>
                <ul class="mt-2 space-y-2">@foreach ($buyerLinks as $name => $link)<li class="break-all rounded-xl bg-sand p-3"><span class="block font-semibold">{{ $name }}</span><code>{{ $link }}</code></li>@endforeach</ul></section>
        @endif

        @if ($wanted > 0)
            <section class="mt-8 card flex flex-wrap items-center justify-between gap-4 p-5 text-sm" aria-label="{{ __('Buyers looking for islands like yours') }}">
                <div><h2 class="text-lg font-semibold">{{ __('Buyers looking for islands like yours') }}</h2><p class="text-navy/70">{{ trans_choice(':count buyer on the island wanted board is looking in your countries.|:count buyers on the island wanted board are looking in your countries.', $wanted, ['count' => $wanted]) }}</p></div>
                <a href="{{ route('wanted') }}" class="btn-primary">{{ __('See and answer') }}</a></section>
        @endif

        <dl class="mt-8 grid grid-cols-2 gap-4 md:grid-cols-4">
            @foreach (['Views' => $stats['views'], 'Enquiries' => $stats['enquiries'], 'New enquiries' => $stats['new_enquiries'], 'Favourites' => $stats['favourites']] as $k => $v)
                <div class="panel-stat"><dt class="text-xs uppercase tracking-wide text-navy/70">{{ $k }}</dt><dd class="font-display text-3xl font-bold">{{ number_format($v) }}</dd></div>@endforeach
        </dl>

        <div class="panel-table mt-10 overflow-x-auto"><table class="w-full min-w-[36rem] text-left text-sm">
            <thead class="text-xs uppercase text-navy/70"><tr><th class="p-3">{{ __('Island') }}</th><th class="p-3">{{ __('Status') }}</th><th class="p-3">{{ __('Views') }}</th><th class="p-3">{{ __('Enquiries') }}</th><th class="p-3">{{ __('Saved') }}</th><th class="p-3"></th></tr></thead>
            <tbody class="[&_tr]:border-t [&_tr]:border-navy/10 [&_td]:p-3">
            @forelse ($islands as $i)
                <tr><td class="font-semibold">{{ $i->getTranslation('title', 'en') }}
                    @php $q = $quality[$i->id]; @endphp
                    <details class="mt-1 text-xs font-normal"><summary class="inline-flex min-h-11 cursor-pointer items-center text-navy/70">{{ __('Listing quality: :score/100', ['score' => $q['score']]) }}</summary>@if ($q['tips'])<ul class="mt-1 list-disc pl-4">@foreach ($q['tips'] as $tip)<li>{{ $tip }}</li>@endforeach</ul>@else<p class="mt-1">{{ __('Nothing to improve. Great listing.') }}</p>@endif</details>
                    <svg viewBox="0 0 100 26" class="mt-1 h-6 w-28 text-teal-ink" role="img" aria-label="Views in the last 30 days: {{ array_sum($series[$i->id]) }}"><polyline points="{{ $counter->sparkline($series[$i->id]) }}" fill="none" stroke="currentColor" stroke-width="1.5" /></svg><span class="text-xs font-normal text-navy/70">{{ __(':count views in 30 days', ['count' => array_sum($series[$i->id])]) }}</span>
                    @if ($i->status === 'live')<details class="mt-1 text-xs font-normal"><summary class="inline-flex min-h-11 cursor-pointer items-center text-navy/70">{{ __('Show this island on your website') }}</summary><p class="mt-1">{{ __('Paste this where you want the card to appear:') }}</p><textarea readonly rows="3" class="field" onclick="this.select()" aria-label="{{ __('Embed code') }}">&lt;iframe src="{{ route('islands.embed', $i->slug) }}" width="360" height="430" style="border:0;max-width:100%" loading="lazy" title="{{ $i->getTranslation('title', 'en') }}"&gt;&lt;/iframe&gt;</textarea></details>@endif</td>
                    <td><x-badge>{{ ucfirst($i->status) }}</x-badge>@if ($i->status === 'rejected' && $i->rejection_reason)<span class="mt-1 block max-w-xs text-xs text-danger">{{ __('Reason: :reason', ['reason' => $i->rejection_reason]) }}</span>@endif @if ($i->expires_at && in_array($i->status, ['live', 'expired']))<span class="mt-1 block text-xs text-navy/70">{{ $i->status === 'expired' ? 'Expired' : 'Expires' }} {{ $i->expires_at->toFormattedDateString() }}</span>@endif</td><td>{{ $i->views }}</td><td>{{ $i->enquiries_count }}</td><td>{{ $i->favourited_by_count }}</td>
                    <td class="align-top"><div class="flex flex-col items-end gap-2">
                        <div class="flex flex-wrap justify-end gap-2">
                            <a class="btn-primary !py-1.5" href="{{ route('host.islands.wizard', [$i, 1]) }}">{{ __('Edit') }}</a>
                            @if (app(\App\Actions\Islands\ChangeIslandStatus::class)->canRenew($i))<form method="POST" action="{{ route('host.islands.status', $i) }}">@csrf<input type="hidden" name="action" value="renew"><button class="btn-gold !py-1.5">{{ __('Renew') }}</button></form>@endif
                        </div>
                        <details class="min-w-36 text-start"><summary class="btn-ghost !py-1.5 w-full cursor-pointer list-none justify-center whitespace-nowrap">{{ __('More') }} ▾</summary>
                            <div class="mt-2 flex flex-col gap-0.5 rounded-xl bg-sand p-1 text-sm [&_a]:block [&_a]:rounded-lg [&_a]:px-3 [&_a]:py-3 [&_a:hover]:bg-white [&_button]:block [&_button]:w-full [&_button]:rounded-lg [&_button]:px-3 [&_button]:py-3 [&_button]:text-start [&_button:hover]:bg-white">
                                <a href="{{ route('host.availability', $i) }}">{{ __('Calendar') }}</a>
                                <a href="{{ route('host.tour', $i) }}">{{ __('3D / Tour') }}</a>
                                @foreach (['live' => [['pause', 'Pause']], 'paused' => [['resume', 'Resume'], ['sold', 'Mark sold']]] as $st => $acts)
                                    @if ($i->status === $st) @foreach ($acts as [$a, $l])<form method="POST" action="{{ route('host.islands.status', $i) }}">@csrf<input type="hidden" name="action" value="{{ $a }}"><button>{{ __($l) }}</button></form>@endforeach @endif
                                @endforeach
                                @if ($i->status === 'live')<form method="POST" action="{{ route('host.islands.status', $i) }}">@csrf<input type="hidden" name="action" value="sold"><button>{{ __('Mark sold') }}</button></form>@endif
                            </div></details>
                    </div></td></tr>
            @empty
                <tr><td colspan="6" class="py-10 text-center text-navy/70">{{ __('No islands yet. Add your first one.') }}</td></tr>
            @endforelse
            </tbody></table></div>
    </div>
    @if ($host->is_broker)
        <section class="mt-8 card p-5" aria-label="{{ __('Broker terms') }}"><h2 class="text-lg font-semibold">{{ __('Broker terms and deals') }}</h2>
            <p class="mt-2 text-sm">@if ($host->agreement_signed_on){{ __('Commission :percent% · agreement signed :date', ['percent' => (float) $host->commission_percent, 'date' => $host->agreement_signed_on->translatedFormat('j M Y')]) }}@else {{ __('No signed agreement on file yet. We will send you the terms.') }} @endif</p>
            @if ($host->deals->isNotEmpty())<div class="mt-3 overflow-x-auto"><table class="w-full text-left text-sm"><thead><tr><th class="py-2">{{ __('Island') }}</th><th>{{ __('Stage') }}</th><th>{{ __('Commission') }}</th></tr></thead><tbody>
                @foreach ($host->deals as $d)<tr class="border-t border-navy/10"><td class="py-2">{{ $d->island?->getTranslation('title', 'en') }}</td><td>{{ \App\Models\Deal::STAGES[$d->stage] ?? $d->stage }}</td><td>{{ $d->commission_amount === null ? '' : $d->currency.' '.number_format((float) $d->commission_amount, 2) }}</td></tr>@endforeach
            </tbody></table></div>@endif
        </section>
    @endif
</x-panel>
