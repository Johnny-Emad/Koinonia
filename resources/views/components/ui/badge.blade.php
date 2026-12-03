{{--
    Badge Component
    Props:
        $variant – 'brand' (default) | 'steel' | 'success' | 'warning' | 'muted'
--}}
@props([
    'variant' => 'brand',
])

@php
$variantClasses = match ($variant) {
    'steel'   => 'bg-steel-100 text-steel-800',
    'success' => 'bg-success-bg text-success-text',
    'warning' => 'bg-warning-bg text-warning-text',
    'muted'   => 'bg-parchment-100 text-text-muted',
    default   => 'bg-brand-100 text-brand-800',
};
$base = "inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold tracking-wide {$variantClasses}";
@endphp

<span {{ $attributes->merge(['class' => $base]) }}>
    {{ $slot }}
</span>
