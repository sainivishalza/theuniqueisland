<ul class="mx-auto max-w-3xl list-disc space-y-1 px-4 py-4 pl-10">@foreach ($d['items'] ?? [] as $item)<li>{{ is_array($item) ? ($item['item'] ?? '') : $item }}</li>@endforeach</ul>
