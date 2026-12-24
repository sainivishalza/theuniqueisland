<x-app-layout :title="__('How we verify listings')" :description="__('What the Verified badge on a private island listing means, and what it does not.')">
    <div class="mx-auto max-w-3xl px-4 py-10"><h1 class="text-4xl font-bold">{{ __('How we verify listings') }}</h1><div class="gold-rule mt-3"></div>
        <div class="mt-8 space-y-4">
            <h2 class="text-2xl font-semibold">{{ __('What every listing goes through') }}</h2>
            <p>{{ __('Hosts upload ownership documents when they submit a listing. A person on our team reads the listing and the documents before it is published, and may reject it with a reason. Listings can also be taken down after publication if a report shows a problem.') }}</p>
            <h2 class="text-2xl font-semibold">{{ __('What the "Verified" badge means') }}</h2>
            <p>{!! __('A listing only gets the badge when our team has :seen and :spoken by phone or video. If the host changes the ownership details of a published listing (ownership type, lease length, location, size or whether it is for sale or rent), the listing goes back to review and the badge is re-checked.', ['seen' => '<strong>'.e(__('seen the ownership documents')).'</strong>', 'spoken' => '<strong>'.e(__('spoken to the host')).'</strong>']) !!}</p>
            @if (rescue(fn () => app(\App\Settings\VerificationSettings::class)->needs_lawyer, true, false))
                <p>{{ __('An independent partner lawyer must also confirm in writing that the seller owns the island. Where a country\'s land registry is open to the public, we compare the name on the title with the registry too.') }}</p>
            @endif
            <h2 class="text-2xl font-semibold">{{ __('What it does not mean') }}</h2>
            <p class="rounded-xl bg-gold/10 p-3">{!! __('The badge is not a legal opinion and not a guarantee of title. Island ownership rules differ in every country, and documents can be forged or out of date. :lawyer We never take payments or deposits on this site, and you should never send a deposit to anyone before the title is checked.', ['lawyer' => '<strong>'.e(__('Always have an independent local lawyer check the title before you pay anything.')).'</strong>']) !!}</p>
            <h2 class="text-2xl font-semibold">{{ __('Protect yourself') }}</h2>
            <ul class="list-disc space-y-1 ps-5"><li>{{ __('Be wary of anyone who asks for a deposit, a "processing fee", gift cards, cryptocurrency or a money transfer before you have seen the island and had the title checked.') }}</li>
                <li>{{ __('Be wary of a price far below similar islands, and of pressure to decide quickly.') }}</li>
                <li>{!! __('Read our :link.', ['link' => '<a class="underline" href="'.route('scam-alerts').'">'.e(__('scam alerts')).'</a>']) !!}</li>
                <li>{!! __('Use the :report link on any island page. Reports go to our team, not to the host.', ['report' => '<em>'.e(__('Report this listing')).'</em>']) !!}</li></ul>
            <p>{{ __('We hold messages that look like scams for review before they reach a host. If yours was held by mistake, a team member releases it after a check.') }}</p>
        </div></div>
</x-app-layout>
