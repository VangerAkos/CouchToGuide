@props(['variant' => 'info'])

@php
    $variants = [
        'info' => 'border-ink-border-strong bg-cream-3',
        'success' => 'border-ink-border-strong bg-cream-3',
        'error' => 'border-red-800/40 bg-cream-4',
    ];
@endphp

<div
    role="{{ $variant === 'error' ? 'alert' : 'status' }}"
    {{ $attributes->class(['border p-3 text-sm text-ink', $variants[$variant]]) }}
>
    {{ $slot }}
</div>
