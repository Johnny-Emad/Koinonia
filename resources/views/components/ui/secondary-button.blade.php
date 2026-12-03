{{--
    Secondary Button Component
    Props:
        $tag   – 'button' (default) or 'a'
        $href  – URL when $tag='a'
        $type  – button type, default 'button'
        $size  – 'sm' | 'md' (default) | 'lg'
    Slots:
        default – button label
--}}
@props([
    'tag'  => 'button',
    'href' => null,
    'type' => 'button',
    'size' => 'md',
])

@php
$sizeClasses = match ($size) {
    'sm'    => 'px-3 py-1.5 text-sm',
    'lg'    => 'px-7 py-3.5 text-base',
    default => 'px-5 py-2.5 text-sm',
};

$base = "inline-flex items-center justify-center gap-2 font-semibold rounded-lg
         bg-white/90 text-brand-900 border border-brand-200
         shadow-sm transition-all duration-200
         hover:bg-parchment-100 hover:border-brand-300 hover:shadow-md
         active:bg-parchment-200 active:scale-[0.98]
         focus-visible:outline-2 focus-visible:outline-brand-700
         disabled:opacity-50 disabled:cursor-not-allowed disabled:pointer-events-none
         {$sizeClasses}";
@endphp

@if ($tag === 'a')
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $base]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $base]) }}>
        {{ $slot }}
    </button>
@endif
