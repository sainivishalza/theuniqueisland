<x-panel title="{{ __('Enquiries') }}">
    <div class="panel-page max-w-5xl"><div class="panel-hero"><p class="text-xs uppercase tracking-[0.25em] text-gold">{{ __('Hosting') }}</p><h1>{{ __('Enquiries') }}</h1></div>
        @if (session('status'))<p class="mt-4 alert alert-success">{{ session('status') }}</p>@endif
        <div class="mt-8 space-y-4">@forelse ($enquiries as $e)
            <article class="card p-5"><div class="flex flex-wrap items-start justify-between gap-3"><div>
                <p class="font-semibold">{{ $e->name }} <span class="font-normal text-navy/70">{{ $e->email }}{{ $e->phone ? ' · '.$e->phone : '' }}</span></p>
                @php $lead = app(\App\Support\LeadScore::class)->label($e); @endphp
                <p class="text-xs text-navy/70"><x-badge class="{{ $lead === 'strong' ? '!bg-teal-ink !text-white' : '' }}" data-lead="{{ $lead }}">{{ ['strong' => 'Strong lead', 'normal' => 'Normal', 'low' => 'Low detail'][$lead] }}</x-badge> {{ ucfirst($e->type) }} · {{ $e->island->getTranslation('title', 'en') }} · {{ $e->created_at->diffForHumans() }}</p>
                @if ($e->offer_amount)<p class="mt-1 text-sm font-semibold text-teal-ink">{{ __('Offer: :amount', ['amount' => $e->offer_currency.' '.number_format((float) $e->offer_amount)]) }}@if ($e->island->sale_price && $e->island->sale_currency === $e->offer_currency) ({{ __(':percent% of the asking price', ['percent' => round((float) $e->offer_amount / (float) $e->island->sale_price * 100)]) }})@endif</p>@endif
                @if ($e->check_in)<p class="text-xs">{{ __('Dates: :from – :to, guests: :guests', ['from' => $e->check_in->toFormattedDateString(), 'to' => $e->check_out?->toFormattedDateString(), 'guests' => $e->guests]) }}</p>@endif</div>
                <form method="POST" action="{{ route('host.enquiries.update', $e) }}" class="flex gap-2">@csrf @method('PATCH')
                    <select name="status" class="field text-sm">@foreach (['new', 'contacted', 'completed', 'closed'] as $s)<option value="{{ $s }}" @selected($e->status === $s)>{{ ucfirst($s) }}</option>@endforeach</select>
                    <button class="btn-ghost !py-2">{{ __('Update') }}</button></form></div>
                <p class="mt-3 whitespace-pre-line text-sm">{{ $e->message }}</p>
                @foreach ($e->replies as $r)<div class="mt-3 rounded-xl bg-sand p-3 text-sm"><p class="text-xs text-navy/70">{{ __('Your reply') }} · {{ $r->created_at->diffForHumans() }}</p><p class="whitespace-pre-line">{{ $r->body }}</p></div>@endforeach
                @if ($e->status !== 'closed')<details class="mt-3"><summary class="cursor-pointer text-sm font-semibold underline decoration-gold">{{ __('Reply') }}</summary>
                    <form method="POST" action="{{ route('host.enquiries.reply', $e) }}" class="mt-2 space-y-2" x-data="{ body: '' }">@csrf
                        @if ($templates->isNotEmpty())<select class="field text-sm" aria-label="{{ __('Insert a template') }}" @change="body = $event.target.value; $event.target.selectedIndex = 0"><option value="">{{ __('Insert a template…') }}</option>@foreach ($templates as $t)<option value="{{ $t->body }}">{{ $t->title }}</option>@endforeach</select>@endif
                        <textarea name="body" aria-label="{{ __('Your reply') }}" x-model="body" rows="4" required minlength="2" maxlength="3000" class="field" placeholder="Write your reply to {{ $e->name }}"></textarea>
                        <label class="flex items-start gap-2 text-xs"><input type="checkbox" name="share_email" value="1" checked> {{ __('Let :name answer me directly by email (this shares your email address with them)', ['name' => $e->name]) }}</label>
                        <button class="btn-primary !py-2">{{ __('Send reply') }}</button></form></details>@endif</article>
        @empty<div class="card p-10 text-center"><svg viewBox="0 0 24 24" class="icon mx-auto h-10 w-10 text-teal-ink" aria-hidden="true"><path d="M4 5h16v12H8l-4 4zM8 9h8M8 12h5"/></svg><p class="mt-3 font-display text-2xl">{{ __('No enquiries yet.') }}</p><p class="mx-auto mt-2 max-w-md text-sm text-navy/70">{{ __('When someone writes about one of your islands, it appears here and in your email.') }}</p></div>@endforelse</div>
        <div class="mt-6">{{ $enquiries->links() }}</div>
        <section class="mt-12"><h2 class="text-2xl font-semibold">{{ __('Reply templates') }}</h2><p class="text-sm text-navy/70">{{ __('Save answers you send often. Pick one from the Reply box.') }}</p>
            <ul class="mt-3 space-y-2">@foreach ($templates as $t)<li class="card flex items-start justify-between gap-3 p-4 text-sm"><div><p class="font-semibold">{{ $t->title }}</p><p class="whitespace-pre-line text-navy/70">{{ \Illuminate\Support\Str::limit($t->body, 160) }}</p></div>
                <form method="POST" action="{{ route('host.templates.destroy', $t) }}">@csrf @method('DELETE')<button class="btn-ghost !py-1.5">{{ __('Delete') }}</button></form></li>@endforeach</ul>
            <form method="POST" action="{{ route('host.templates.store') }}" class="mt-4 space-y-2">@csrf<input name="title" aria-label="{{ __('Template name') }}" required maxlength="60" placeholder="{{ __('Template name') }}" class="field"><textarea name="body" rows="3" required maxlength="3000" placeholder="{{ __('Template text') }}" aria-label="{{ __('Template text') }}" class="field"></textarea><button class="btn-ghost !py-2">{{ __('Save template') }}</button></form></section></div>
</x-panel>
