<x-app-layout title="Contact">
    <div class="mx-auto max-w-3xl px-4 py-10"><h1 class="text-4xl font-bold">Contact</h1><div class="gold-rule mt-3"></div>
        <div class="mt-8 space-y-4"><p>Email <a class="underline" href="mailto:{{ app(\App\Settings\SiteSettings::class)->contact_email }}">{{ app(\App\Settings\SiteSettings::class)->contact_email }}</a>.</p></div></div>
</x-app-layout>
