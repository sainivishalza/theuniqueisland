<x-app-layout title="Profile">
    <div class="mx-auto max-w-xl px-4 py-10"><h1 class="text-4xl font-bold">Profile</h1><div class="gold-rule mt-3"></div>
        @if (session('status'))<p class="mt-4 rounded-xl bg-teal/10 p-3 text-sm text-teal-ink">{{ session('status') }}</p>@endif
        @if ($errors->any())<ul class="mt-4 rounded-xl bg-red-50 p-3 text-sm text-red-700">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>@endif
        <form method="POST" action="{{ route('account.profile.update') }}" hx-boost="false" class="mt-8 space-y-4">@csrf @method('PUT')
            <input name="name" value="{{ old('name', $user->name) }}" required class="w-full rounded-xl border-navy/20">
            <input name="phone" value="{{ old('phone', $user->phone) }}" placeholder="Phone" class="w-full rounded-xl border-navy/20">
            <select name="country" class="w-full rounded-xl border-navy/20"><option value="">Country</option>@foreach ($countries as $c)<option value="{{ $c->code }}" @selected(old('country', $user->country) === $c->code)>{{ $c->name }}</option>@endforeach</select>
            <select name="currency" class="w-full rounded-xl border-navy/20">@foreach ($currencies as $c)<option @selected(old('currency', $user->currency) === $c)>{{ $c }}</option>@endforeach</select>
            <select name="locale" class="w-full rounded-xl border-navy/20">@foreach (config('app.supported_locales') as $l)<option value="{{ $l }}" @selected($user->locale === $l)>{{ strtoupper($l) }}</option>@endforeach</select>
            <button class="btn-primary">Save profile</button></form>
        <div class="mt-12 rounded-2xl border border-navy/10 p-5"><p class="font-semibold">Download my data</p><p class="mt-1 text-sm">A JSON file with your profile, favourites, searches, enquiries and reviews.</p><a class="btn-ghost mt-3" href="{{ route('account.export') }}" hx-boost="false">Download</a></div>
        <form method="POST" action="{{ route('account.destroy') }}" hx-boost="false" class="mt-6 rounded-2xl border border-red-200 p-5">@csrf @method('DELETE')
            <p class="font-semibold">Delete my account and data</p><p class="mt-1 text-sm">This permanently removes your account{{ $user->host ? ', host profile and listings' : '' }}. Enquiries you sent stay with the host but are no longer linked to you.</p>
            <input name="password" type="password" placeholder="Confirm your password" required class="mt-3 w-full rounded-xl border-navy/20"><button class="btn-ghost mt-3 !border-red-400 !text-red-700" onclick="return confirm('Delete your account permanently?')">Delete my data</button></form>
    </div>
</x-app-layout>
