<x-app-layout :title="__('Your email choices')">
    <div class="mx-auto max-w-xl px-4 py-10"><h1 class="text-3xl font-bold">{{ __('Your email choices') }}</h1><div class="gold-rule mt-3"></div>
        @if (session('status'))<p class="alert-success mt-4" role="status">{{ session('status') }}</p>@endif
        <p class="mt-4 text-sm">{{ __('For :email. Untick anything you do not want; we only ever send what you asked for.', ['email' => $email]) }}</p>
        <form method="POST" action="{{ request()->fullUrl() }}" hx-boost="false" class="card mt-6 grid gap-3 p-5">@csrf
            @foreach (\App\Models\EmailPreference::KINDS as $key => $label)
                <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="{{ $key }}" value="1" class="mt-1" @checked(! $pref->unsubscribed_all_at && ($pref->exists ? $pref->{$key} : true))> <span>{{ __($label) }}</span></label>
            @endforeach
            <label class="flex items-start gap-2 border-t border-navy/10 pt-3 text-sm"><input type="checkbox" name="unsubscribe_all" value="1" class="mt-1" @checked($pref->unsubscribed_all_at)> <span>{{ __('Stop all emails to this address') }}</span></label>
            <div><button class="btn-primary">{{ __('Save my choices') }}</button></div>
        </form>
    </div>
</x-app-layout>
