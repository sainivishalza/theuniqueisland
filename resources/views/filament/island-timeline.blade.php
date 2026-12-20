<ol style="display:grid;gap:8px;font-size:14px">
    @foreach ($events as $event)
        <li style="border-left:3px solid var(--primary-600);padding:2px 0 2px 10px"><span style="opacity:.7">{{ $event['at']->format('j M Y, H:i') }}</span><div>{{ $event['what'] }}</div></li>
    @endforeach
</ol>
