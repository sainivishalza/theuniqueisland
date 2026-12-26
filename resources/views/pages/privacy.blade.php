<x-app-layout description="How The Unique Island collects, uses and protects your personal information." title="Privacy">
    <div class="mx-auto max-w-3xl px-4 py-10"><h1 class="text-4xl font-bold">Privacy</h1><div class="gold-rule mt-3"></div>
        <p class="mt-4 rounded-xl bg-gold/10 p-3 text-sm">Working draft for review by a qualified lawyer before launch, including compliance with the Philippine Data Privacy Act of 2012 and, where relevant, the GDPR.</p>
        <div class="mt-8 space-y-4 [&_h2]:pt-4 [&_p]:max-w-[60ch]">
            <h2 class="text-2xl font-semibold">What we collect</h2>
            <p>Account details (name, email, optional phone, country), enquiries and booking requests you send, favourites and saved searches, reviews, and for hosts a display name, company, licence number and an ID document that only our review team can see.</p>
            <h2 class="text-2xl font-semibold">Why we use it</h2>
            <p>To run the marketplace: show listings, pass your enquiry to the host, send emails you asked for (alerts, approvals), keep the service secure and prevent abuse. We do not sell personal data and we do not take payments on this site.</p>
            <h2 class="text-2xl font-semibold">How long we keep it</h2>
            <p>Enquiries and the replies to them are deleted automatically {{ config('marketplace.retention.enquiries_months') }} months after they were sent. Newsletter signups that are never confirmed are deleted after a week. If you unsubscribe we keep only your address, marked as unsubscribed, so we never email it again. You can ask us to delete your data sooner at any time.</p>
            <h2 class="text-2xl font-semibold">Newsletter</h2>
            <p>If you subscribe we store your email address and the date you confirmed it. We only email addresses that clicked the confirmation link, every email has an unsubscribe link, and you can ask us to delete your address at any time.</p>
            <h2 class="text-2xl font-semibold">Visit statistics</h2>
            <p>If the site owner has turned on cookie-free statistics, a privacy-friendly service counts page views without cookies and without storing anything on your device or following you between sites.</p>
            <h2 class="text-2xl font-semibold">Cookies</h2>
            <p>Essential cookies keep you signed in and protect forms. Google Analytics runs only if you accept cookies and the site owner has enabled it. The cookie-free statistics described above set no cookies, so they do not depend on that choice. You can change your choice by clearing this site's data in your browser.</p>
            <h2 class="text-2xl font-semibold">Your rights</h2>
            <p>You can access, correct, download and delete your data. Signed-in users can <a class="underline" href="{{ route('account.profile') }}">download or delete their data</a> from their profile. You may also object to processing or complain to the National Privacy Commission (Philippines) or your local authority.</p>
            <h2 class="text-2xl font-semibold">Retention and sharing</h2>
            <p>Enquiries are shared with the host of the island you asked about. We keep data while your account is active; when you delete your account your profile, host data and listings are removed and enquiries you sent are kept without your identity. Backups are rotated on a fixed schedule.</p>
            <h2 class="text-2xl font-semibold">Contact</h2>
            <p>Questions or requests: <a class="underline" href="mailto:{{ app(\App\Settings\SiteSettings::class)->contact_email }}">{{ app(\App\Settings\SiteSettings::class)->contact_email }}</a>.</p>
        </div></div>
</x-app-layout>
