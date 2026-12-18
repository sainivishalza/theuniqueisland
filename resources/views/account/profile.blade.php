<x-panel :title="__('Profile')">
    <div class="panel-page max-w-xl"><h1 class="text-4xl font-bold">{{ __('Profile') }}</h1><div class="gold-rule mt-3"></div>
        @if (session('status'))<p class="mt-4 alert alert-success">{{ session('status') }}</p>@endif
        @if ($errors->any())<ul class="mt-4 alert alert-error">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>@endif
        <form method="POST" action="{{ route('account.profile.update') }}" hx-boost="false" class="mt-8 space-y-4">@csrf @method('PUT')
            <input name="name" value="{{ old('name', $user->name) }}" required class="field">
            <input name="phone" value="{{ old('phone', $user->phone) }}" placeholder="{{ __('Phone') }}" class="field">
            <select name="country" class="field"><option value="">{{ __('Country') }}</option>@foreach ($countries as $c)<option value="{{ $c->code }}" @selected(old('country', $user->country) === $c->code)>{{ $c->name }}</option>@endforeach</select>
            <select name="currency" class="field">@foreach ($currencies as $c)<option @selected(old('currency', $user->currency) === $c)>{{ $c }}</option>@endforeach</select>
            <select name="locale" class="field">@foreach (config('app.supported_locales') as $l)<option value="{{ $l }}" @selected($user->locale === $l)>{{ strtoupper($l) }}</option>@endforeach</select>
            <button class="btn-primary">{{ __('Save profile') }}</button></form>
        <div class="mt-12 rounded-2xl border border-navy/10 p-5"><p class="font-semibold">{{ __('Download my data') }}</p><p class="mt-1 text-sm">{{ __('A JSON file with your profile, favourites, searches, enquiries and reviews.') }}</p><a class="btn-ghost mt-3" href="{{ route('account.export') }}" hx-boost="false">{{ __('Download') }}</a></div>
        <form method="POST" action="{{ route('account.destroy') }}" hx-boost="false" class="mt-6 rounded-2xl border border-danger/30 p-5">@csrf @method('DELETE')
            <p class="font-semibold">{{ __('Delete my account and data') }}</p><p class="mt-1 text-sm">{{ __('This permanently removes your account. Enquiries you sent stay with the host but are no longer linked to you.') }} @if ($user->host){{ __('Your host profile and listings are removed too.') }}@endif</p>
            <input name="password" type="password" placeholder="{{ __('Confirm your password') }}" required class="mt-3 field"><button class="btn-ghost mt-3 !border-danger !text-danger" onclick="return confirm('Delete your account permanently?')">{{ __('Delete my data') }}</button></form>
    </div>
</x-panel>
