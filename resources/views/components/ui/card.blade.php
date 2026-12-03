{{--
    Card / Surface Component
    Props:
        $elevated – bool, adds stronger shadow (default false)
        $padded   – bool, adds standard padding (default true)
    Slots:
        default – card content
--}}
@props([
    'elevated' => false,
    'padded'   => true,
])

@php
$shadowClass  = $elevated ? 'shadow-xl' : 'shadow-md';
$paddingClass = $padded ? 'p-6 sm:p-8' : '';
$base = "rounded-2xl bg-white border border-border {$shadowClass} {$paddingClass}";
@endphp

<div {{ $attributes->merge(['class' => $base]) }}>
    {{ $slot }}
</div>
