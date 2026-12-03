{{--
    Text Input Component
    Props:
        $id    – input id (required)
        $name  – input name (defaults to $id)
        $type  – input type (default 'text')
        $label – visible label text
        $error – error message string
--}}
@props([
    'id'    => null,
    'name'  => null,
    'type'  => 'text',
    'label' => null,
    'error' => null,
])

@php $name = $name ?? $id; @endphp

<div>
    @if ($label)
        <label for="{{ $id }}" class="mb-1.5 block text-sm font-medium text-text-secondary">
            {{ $label }}
        </label>
    @endif

    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        {{ $attributes->merge([
            'class' => 'block w-full rounded-lg border border-border bg-white
                        px-3.5 py-2.5 text-sm text-text-primary placeholder:text-text-muted
                        shadow-sm transition duration-150
                        focus:border-brand-600 focus:ring-2 focus:ring-brand-200 focus:outline-none
                        ' . ($error ? 'border-brand-500 focus:border-brand-700 focus:ring-brand-200' : '')
        ]) }}
    />

    @if ($error)
        <p class="mt-1.5 text-xs text-brand-700">{{ $error }}</p>
    @endif
</div>
