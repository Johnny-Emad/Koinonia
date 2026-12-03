{{--
    Page Container Component
    Provides consistent max-width and horizontal padding.
    Props:
        $maxWidth – 'sm' | 'md' | 'lg' | 'xl' (default) | '2xl' | '7xl'
--}}
@props([
    'maxWidth' => 'xl',
])

@php
$maxWidthClass = match ($maxWidth) {
    'sm'  => 'max-w-sm',
    'md'  => 'max-w-md',
    'lg'  => 'max-w-lg',
    '2xl' => 'max-w-2xl',
    '7xl' => 'max-w-7xl',
    default => 'max-w-xl',
};
@endphp

<div {{ $attributes->merge(['class' => "mx-auto w-full {$maxWidthClass} px-4 sm:px-6"]) }}>
    {{ $slot }}
</div>
