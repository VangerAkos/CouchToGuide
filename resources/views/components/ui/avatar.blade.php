@props(['src' => null, 'name', 'size' => 'md'])

@php
    $sizes = [
        'sm' => 'h-8 w-8 text-xs',
        'md' => 'h-11 w-11 text-sm',
        'lg' => 'h-16 w-16 text-base',
        'xl' => 'h-24 w-24 text-xl',
    ];

    $initials = collect(preg_split('/\s+/', trim($name)))
        ->filter()
        ->take(2)
        ->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp

<span {{ $attributes->class(['relative inline-flex shrink-0 items-center justify-center overflow-hidden rounded-full border border-ink-border bg-cream-4 font-medium text-ink', $sizes[$size]]) }}>
    <span aria-hidden="true">{{ $initials }}</span>
    @if ($src)
        <img
            src="{{ $src }}"
            alt="{{ $name }}"
            loading="lazy"
            referrerpolicy="no-referrer"
            data-fallback-image
            class="absolute inset-0 h-full w-full object-cover"
        >
    @endif
</span>
