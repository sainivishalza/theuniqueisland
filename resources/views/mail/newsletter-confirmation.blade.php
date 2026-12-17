<x-mail::message>
# Confirm your subscription

Someone (hopefully you) asked to receive news about private islands from The Unique Island. Click the button to confirm. The link works for 3 days.

<x-mail::button :url="$confirmUrl">Yes, subscribe me</x-mail::button>

If you did not ask for this, ignore this email: nothing will be sent to you. You can also [make sure we never mail this address]({{ $unsubscribeUrl }}).
</x-mail::message>
