@props(['active' => ''])
<nav class="flex flex-wrap gap-2 text-sm" aria-label="Host">
    @foreach (['dashboard' => ['Dashboard', route('host.dashboard')], 'enquiries' => ['Enquiries', route('host.enquiries')], 'questions' => ['Questions', route('host.questions')], 'plan' => ['Plan', route('host.plan')], 'import' => ['Import', route('host.import')], 'security' => ['Security', route('security.show')]] as $k => [$label, $url])
        <a href="{{ $url }}" class="rounded-full px-4 py-2 {{ $active === $k ? 'bg-navy text-white' : 'bg-sand' }}">{{ $label }}</a>
    @endforeach
</nav>
