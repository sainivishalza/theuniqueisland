@props(['name', 'label', 'type' => 'text', 'value' => null, 'rows' => null, 'when' => true, 'wrap' => ''])
@php
    $id = 'f-'.$name.'-'.\Illuminate\Support\Str::random(5);
    $error = $when ? $errors->first($name) : '';
    $current = $type === 'password' ? null : ($when ? old($name, $value) : $value);
@endphp
<div class="{{ $wrap }}">
    <label for="{{ $id }}" class="mb-1 block text-sm font-medium">{{ $label }}</label>
    @if ($rows)
        <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif {{ $attributes->merge(['class' => 'field']) }}>{{ $current }}</textarea>
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ $current }}" @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif {{ $attributes->merge(['class' => 'field']) }}>
    @endif
    @if ($error)<p id="{{ $id }}-error" class="mt-1 text-sm text-danger">{{ $error }}</p>@endif
</div>
