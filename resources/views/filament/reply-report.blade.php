<div class="space-y-4 text-sm">
    @foreach ($rows as $heading => $lines)
        <div><p class="font-semibold">{{ $heading }}</p>
            <table class="mt-1 w-full"><thead><tr class="text-start"><th class="text-start">Name</th><th class="text-end">Written to</th><th class="text-end">Replied</th></tr></thead>
                <tbody>@forelse ($lines as $line)<tr><td>{{ $line['name'] }}</td><td class="text-end">{{ $line['written'] }}</td><td class="text-end">{{ $line['replied'] }}</td></tr>@empty<tr><td colspan="3">Nobody has been written to yet.</td></tr>@endforelse</tbody></table></div>
    @endforeach
</div>
