@php($f = $lead->facts ?? [])
<div class="space-y-3 text-sm">
    <p class="rounded-lg bg-gray-100 p-3 dark:bg-gray-800">Only use this with owners who have publicly listed the island. Do not copy their photos or text, and stop if they ask you to. We never publish a lead without the owner's agreement.</p>
    <textarea readonly rows="12" class="w-full rounded-lg border p-3 font-mono text-xs dark:bg-gray-900" onclick="this.select()">Subject: Your island{{ ! empty($f['title']) ? ' "'.$f['title'].'"' : '' }} on The Unique Island

Hello,

I came across your island listing{{ ! empty($f['title']) ? ' ("'.$f['title'].'")' : '' }} at {{ $lead->source }}. I run The Unique Island (www.theuniqueisland.com), a marketplace for private islands for sale and rent.

You can list your island with us for free: you write your own description, upload your own photos and ownership documents, and keep full control. We never take payments or deposits on the site, and enquiries go straight to you.

If you would like to be included, you can create a host account here: https://www.theuniqueisland.com/host/become

If you would rather not be contacted again, just reply and we will remove you from our list.

Kind regards,
{{ auth()->user()?->name }}
The Unique Island</textarea>
</div>
