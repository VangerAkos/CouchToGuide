@props(['variant' => 'primary', 'size' => 'md', 'href' => null])

@php
    $variants = [
        'primary' => 'border-ink bg-ink text-cream-canvas hover:bg-ink/90',
        'secondary' => 'border-ink-border-strong bg-cream-1 text-ink hover:bg-cream-4',
        'outline' => 'border-ink-border-strong bg-transparent text-ink hover:bg-cream-1',
        'ghost' => 'border-transparent bg-transparent text-ink hover:bg-cream-1',
    ];

    $sizes = [
        'sm' => 'min-h-9 px-4 py-2 text-sm',
        'md' => 'min-h-[42px] px-5 py-2.5 text-sm',
        'lg' => 'min-h-12 px-7 py-3 text-base',
    ];

    $classes = 'inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-full border font-medium transition-colors duration-150 disabled:cursor-not-allowed disabled:opacity-50 '
        .$variants[$variant].' '.$sizes[$size];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'button'])->class($classes) }}>{{ $slot }}</button>
@endif
