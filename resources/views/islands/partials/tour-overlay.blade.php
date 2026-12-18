@if ($tour['panoramas'])
<script type="application/json" id="tour-data">@json(['panoramas' => $tour['panoramas']])</script>
<div id="tour-overlay" hidden class="fixed inset-0 z-[100] bg-navy" role="dialog" aria-modal="true" aria-label="{{ __('360 photo tour') }}">
    <div id="tour-viewer" class="h-[100dvh] w-full"></div>
    <button id="tour-close" type="button" class="absolute right-3 top-3 z-[101] flex h-11 w-11 items-center justify-center rounded-full bg-navy/80 text-2xl text-white" aria-label="{{ __('Close') }}">×</button>
</div>
@endif
