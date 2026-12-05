@props(['variant' => 'default', 'button' => false])

@php
    $variants = [
        'default' => 'border-ink-border bg-cream-1 text-ink',
        'subtle' => 'border-ink-border bg-transparent text-ink/80',
        'ink' => 'border-ink bg-ink text-cream-canvas',
    ];

    $classes = 'inline-flex items-center gap-1.5 whitespace-nowrap rounded-full border px-3 py-1 text-xs font-medium transition-colors duration-150 '
        .$variants[$variant];
@endphp

@if ($button)
    <button
        {{ $attributes->merge(['type' => 'button'])->class([
            $classes,
            'hover:border-ink/40 aria-pressed:border-ink aria-pressed:bg-ink aria-pressed:text-cream-canvas',
        ]) }}
    >{{ $slot }}</button>
@else
    <span {{ $attributes->class($classes) }}>{{ $slot }}</span>
@endif
