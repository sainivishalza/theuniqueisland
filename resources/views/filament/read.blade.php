<div style="display:grid;gap:14px;font-size:14px">
    @foreach ($details as $label => $value)
        <div>
            <div style="font-size:12px;font-weight:600;opacity:.65">{{ $label }}</div>
            <div style="white-space:pre-wrap;overflow-wrap:anywhere;line-height:1.55">{{ $value }}</div>
        </div>
    @endforeach
</div>
