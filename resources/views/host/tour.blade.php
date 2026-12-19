<x-panel title="3D / Tour">
    <div class="panel-page max-w-3xl"><h1 class="text-4xl font-bold">3D / Tour</h1><div class="gold-rule mt-3"></div>
        <p class="mt-3 text-sm">{{ $island->getTranslation('title', 'en') }} · <a class="underline" href="{{ route('host.dashboard') }}">Back to dashboard</a></p>
        @if (session('status'))<p class="mt-4 alert alert-success">{{ session('status') }}</p>@endif
        @if ($errors->any())<ul class="mt-4 alert alert-error">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>@endif
        <p class="mt-4 rounded-xl bg-sand p-3 text-xs">Visitors see only what really exists: a 360 tour needs 360 photos, a drone video needs a video link, a 3D scan needs a .glb file. Each is labelled honestly on the island page.</p>

        <section class="mt-8" aria-label="Settings"><h2 class="text-xl font-semibold">Settings</h2>
            <form method="POST" action="{{ route('host.tour.settings', $island) }}" class="mt-3 grid gap-3" hx-boost="false">@csrf
                <label class="text-sm">Drone or tour video link (https, YouTube, Vimeo or a .mp4 file)<input name="video_url" type="url" maxlength="500" value="{{ old('video_url', $island->video_url) }}" class="field mt-1"></label>
                <label class="text-sm">Main view<select name="tour_mode" class="field mt-1">@foreach (['none' => 'Automatic (whatever exists)', 'panorama' => '360 photo tour', 'video' => 'Drone video', 'scan' => 'Real 3D scan (I scanned the real island)', 'illustrated' => 'Illustrated 3D (artwork, labelled as such)'] as $v => $t)<option value="{{ $v }}" @selected(old('tour_mode', $island->tour_mode) === $v)>{{ $t }}</option>@endforeach</select></label>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="story_enabled" value="1" @checked(old('story_enabled', $island->story_enabled))> Show the "Island Story" page (a cinematic scroll page for this island)</label>
                <button class="btn-primary justify-self-start">Save</button></form></section>

        <section class="mt-8" aria-label="Story scenes"><h2 class="text-xl font-semibold">Story scenes</h2>
            <p class="mt-1 text-sm text-navy/70">The "Island Story" page is built from your photos, tour, prices and details. A scene appears only if you have the material for it. Choose which scenes show, their order (1 first) and an optional heading.</p>
            <form method="POST" action="{{ route('host.tour.scenes', $island) }}" class="mt-3 space-y-2" hx-boost="false">@csrf
                @foreach ($scenes as $s)<div class="card grid items-center gap-2 p-3 text-sm sm:grid-cols-[6rem_1fr_6rem_10rem]"><span class="font-semibold">{{ ucfirst($s['key']) }}</span>
                    <input name="scenes[{{ $s['key'] }}][caption]" maxlength="60" value="{{ $s['caption'] }}" placeholder="Optional heading" class="field" aria-label="Heading for {{ $s['key'] }}">
                    <input name="scenes[{{ $s['key'] }}][order]" type="number" min="1" max="20" value="{{ $loop->iteration }}" class="field" aria-label="Order of {{ $s['key'] }}">
                    <label class="flex items-center gap-2"><input type="checkbox" name="scenes[{{ $s['key'] }}][enabled]" value="1" @checked($s['enabled'])> Show</label></div>@endforeach
                <button class="btn-primary">Save scenes</button></form></section>

        <section class="mt-8" aria-label="Photo updates"><h2 class="text-xl font-semibold">Photo updates</h2><p class="mt-1 text-sm text-navy/70">Show buyers how the island looks now. Each update appears on your listing with today's date.</p>
            <form method="POST" action="{{ route('host.updates.store', $island) }}" enctype="multipart/form-data" hx-boost="false" class="mt-3 space-y-2">@csrf<input type="file" name="photo" required accept="image/jpeg,image/png,image/webp" class="field" aria-label="Photo"><input name="note" required maxlength="300" placeholder="What does this photo show?" class="field" aria-label="Note"><button class="btn-primary">Add update</button></form>
            <ul class="mt-3 space-y-2 text-sm">@foreach ($island->getMedia('journal')->reverse() as $m)<li class="card flex items-center justify-between gap-3 p-3"><span>{{ $m->created_at->format('j M Y') }} · {{ $m->getCustomProperty('note') }}</span><form method="POST" action="{{ route('host.updates.destroy', [$island, $m->id]) }}" hx-boost="false">@csrf @method('DELETE')<button class="btn-ghost">Remove</button></form></li>@endforeach</ul></section>
        <section class="mt-8" aria-label="360 photos"><h2 class="text-xl font-semibold">360 photos ({{ $panoramas->count() }} of {{ \App\Models\IslandPanorama::MAX_PER_ISLAND }})</h2>
            <details class="mt-2 text-sm"><summary class="cursor-pointer underline">How to shoot a 360 photo with your phone</summary><p class="mt-2 text-navy/80">Open the camera app and choose Panorama or Photo Sphere (Google Camera). Stand still, turn slowly in a full circle, keep the phone upright, shoot at midday with the sun behind you, and keep people out of the scene. A 360 camera (Insta360, Ricoh Theta) is easier and sharper. The photo must be twice as wide as it is tall, at least 2000 pixels wide, at most 12 MB.</p></details>
            <ul class="mt-3 space-y-3">@foreach ($panoramas as $p)<li class="card p-3 text-sm">
                <div class="flex gap-3">@if ($p->previewUrl())<img src="{{ $p->previewUrl() }}" alt="" width="160" height="80" loading="lazy" class="h-20 w-40 rounded object-cover">@endif
                <form method="POST" action="{{ route('host.tour.panoramas.update', [$island, $p]) }}" class="grid flex-1 gap-2" hx-boost="false">@csrf @method('PATCH')
                    <input name="label" required maxlength="60" value="{{ $p->label }}" class="field" aria-label="Name">
                    <div class="grid grid-cols-2 gap-2"><input name="default_yaw" type="number" step="0.01" min="-180" max="180" value="{{ $p->default_yaw }}" class="field" aria-label="Start looking left or right, degrees"><input name="default_pitch" type="number" step="0.01" min="-90" max="90" value="{{ $p->default_pitch }}" class="field" aria-label="Start looking up or down, degrees"></div>
                    @php($others = $panoramas->where('id', '!=', $p->id))
                    @if ($others->isNotEmpty())<p class="text-xs text-navy/70">Arrows to other photos (left/right -180 to 180, up/down -90 to 90):</p>
                    @foreach (array_pad($p->hotspots ?? [], count($p->hotspots ?? []) + 1, []) as $i => $h)<div class="grid grid-cols-4 gap-1"><select name="hotspots[{{ $i }}][target]" class="field" aria-label="Leads to"><option value="">None</option>@foreach ($others as $o)<option value="{{ $o->id }}" @selected(($h['target'] ?? null) == $o->id)>{{ $o->label }}</option>@endforeach</select><input name="hotspots[{{ $i }}][label]" maxlength="40" value="{{ $h['label'] ?? '' }}" placeholder="Label" class="field" aria-label="Arrow label"><input name="hotspots[{{ $i }}][yaw]" type="number" step="0.01" value="{{ $h['yaw'] ?? '' }}" placeholder="Left/right" class="field" aria-label="Arrow left or right"><input name="hotspots[{{ $i }}][pitch]" type="number" step="0.01" value="{{ $h['pitch'] ?? '' }}" placeholder="Up/down" class="field" aria-label="Arrow up or down"></div>@endforeach @endif
                    <button class="btn-ghost justify-self-start !py-1">Save photo</button></form></div>
                <form method="POST" action="{{ route('host.tour.panoramas.destroy', [$island, $p]) }}" class="mt-2" hx-boost="false">@csrf @method('DELETE')<button class="btn-ghost !py-1 text-danger">Remove</button></form></li>@endforeach</ul>
            @if ($panoramas->count() < \App\Models\IslandPanorama::MAX_PER_ISLAND)<form method="POST" action="{{ route('host.tour.panoramas.store', $island) }}" enctype="multipart/form-data" class="mt-3 grid gap-2 sm:grid-cols-3" hx-boost="false">@csrf
                <input name="label" required maxlength="60" placeholder="Name (The dock, The villa)" class="field" aria-label="Name"><input type="file" name="image" required accept="image/jpeg,image/png,image/webp" class="field" aria-label="360 photo"><button class="btn-primary">Add 360 photo</button></form>@endif</section>

        <section class="mt-8" aria-label="3D scan"><h2 class="text-xl font-semibold">Real 3D scan</h2>
            <p class="mt-1 text-sm text-navy/70">A .glb file, at most 25 MB. Compress it first so phones open it quickly. It is labelled "Real 3D scan" only if you choose that as the main view above, which tells visitors it was scanned on the island (Polycam, RealityScan). Any other model is labelled "Illustrated 3D".</p>
            @if ($tour['model'])<p class="mt-2 text-sm">Uploaded ({{ number_format($tour['model']['bytes'] / 1048576, 1) }} MB). <form method="POST" action="{{ route('host.tour.model.destroy', $island) }}" class="inline" hx-boost="false">@csrf @method('DELETE')<button class="underline">Remove</button></form></p>@endif
            @if ($tour['model'])
                <div class="mt-3"><button type="button" class="btn-ghost" data-model-open>Place labels on the model</button>
                    <div id="model-stage" hidden data-src="{{ $tour['model']['url'] }}" data-alt="3D model" data-ar="AR" data-labels="{{ json_encode($tour['model']['labels']) }}" class="relative mt-3"></div>
                    <form method="POST" action="{{ route('host.tour.labels.store', $island) }}" class="mt-3 grid gap-2 sm:grid-cols-3" hx-boost="false">@csrf
                        <input name="text" required maxlength="40" placeholder="Label (e.g. Beach, Dock)" class="field" aria-label="Label">
                        <input name="position" required data-model-spot readonly placeholder="Click a spot on the model" class="field" aria-label="Spot on the model">
                        <button class="btn-primary">Add label</button></form>
                    <ul class="mt-2 text-sm">@foreach ($tour['model']['labels'] as $n => $label)<li class="flex items-center justify-between border-b border-navy/10 py-1">{{ $label['text'] }}<form method="POST" action="{{ route('host.tour.labels.destroy', [$island, $n]) }}" hx-boost="false">@csrf @method('DELETE')<button class="min-h-11 underline">Remove</button></form></li>@endforeach</ul></div>
            @endif
            <form method="POST" action="{{ route('host.tour.model.store', $island) }}" enctype="multipart/form-data" class="mt-3 flex gap-2" hx-boost="false">@csrf<input type="file" name="model" required accept=".glb" class="field" aria-label="3D scan"><button class="btn-primary">Upload</button></form></section>
    </div>
</x-panel>
