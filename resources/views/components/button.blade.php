@props(['variant' => 'primary', 'href' => null])
@php($class = ['primary' => 'btn-primary', 'gold' => 'btn-gold', 'ghost' => 'btn-ghost'][$variant] ?? 'btn-primary')
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'button', 'class' => $class]) }}>{{ $slot }}</button>
@endif
