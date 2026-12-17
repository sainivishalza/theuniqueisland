@foreach ($blocks ?? [] as $block)
    @includeIf('blocks.'.($block['type'] ?? 'missing'), ['d' => $block['data'] ?? []])
@endforeach
