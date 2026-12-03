{{--
    Alert / Message Component
    Props:
        $variant – 'error' (default) | 'success' | 'warning'
--}}
@props([
    'variant' => 'error',
])

@php
$variantClasses = match ($variant) {
    'success' => 'bg-success-bg text-success-text border-green-200',
    'warning' => 'bg-warning-bg text-warning-text border-amber-200',
    default   => 'bg-error-bg text-error-text border-brand-200',
};
$base = "rounded-lg border p-3 text-sm {$variantClasses}";
@endphp

<div role="{{ $variant === 'error' ? 'alert' : 'status' }}" {{ $attributes->merge(['class' => $base]) }}>
    {{ $slot }}
</div>
