<x-panel title="{{ __('Import islands') }}">
    <div class="panel-page max-w-5xl"><div class="panel-hero"><p class="text-xs uppercase tracking-[0.25em] text-gold">{{ __('Hosting') }}</p><h1>{{ __('Import many islands') }}</h1></div>
        @if ($errors->any())<ul class="mt-4 alert alert-error">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>@endif
        <p class="mt-4 text-sm">{{ __('Upload a CSV or Excel file with up to :count islands. Each row becomes a', ['count' => $maxRows]) }} <strong>{{ __('draft') }}</strong> {{ __('in your account: add photos and ownership documents, then submit it for review like any other listing. Duplicates of existing listings are skipped.') }}</p>
        <p class="mt-2 text-sm"><a class="inline-flex min-h-11 items-center underline decoration-gold" href="{{ route('host.import.template') }}">{{ __('Download the template') }}</a></p>
        <form method="POST" action="{{ route('host.import.store') }}" enctype="multipart/form-data" class="mt-6 space-y-3" hx-boost="false">@csrf
            <input type="file" name="file" aria-label="{{ __('CSV or Excel file') }}" required accept=".csv,.txt,.xlsx" class="field"><label class="flex min-h-11 items-center gap-2 text-sm"><input type="checkbox" name="check_only" value="1" checked> {{ __('Only check the file (do not create anything yet)') }}</label>
            <button class="btn-primary">{{ __('Upload') }}</button></form>
        @if ($report)
            <section class="mt-10" aria-live="polite"><h2 class="text-2xl font-semibold">{{ ($checkOnly ?? false) ? 'Check result' : 'Import result' }}</h2>
                <p class="mt-2 text-sm">{{ ($checkOnly ?? false) ? 'Rows that would be imported' : 'Created' }}: <strong>{{ ($checkOnly ?? false) ? $report['summary']['valid'] : $report['summary']['created'] }}</strong> · {{ __('Duplicates skipped: :count', ['count' => $report['summary']['duplicate']]) }} · {{ __('Rows with problems: :count', ['count' => $report['summary']['error']]) }}</p>
                @if ($report['rows'])<ul class="mt-3 space-y-1 text-sm">@foreach ($report['rows'] as $r)<li>{{ __('Row :number', ['number' => $r['row']]) }} {{ $r['title'] ?? '' }}: <strong>{{ $r['status'] }}</strong> {{ $r['message'] ?? '' }}</li>@endforeach</ul>@endif</section>
        @endif</div>
</x-panel>
