@props(['src' => null, 'alt', 'aspect' => 'aspect-[4/3]', 'eager' => false])

<div {{ $attributes->class(['relative overflow-hidden border border-ink-border bg-cream-2', $aspect]) }}>
    <div class="absolute inset-0 flex flex-col items-center justify-center gap-2 p-6 text-center text-ink/70">
        <x-icon name="map-pin" class="h-5 w-5" />
        <span class="text-xs font-medium tracking-wide">{{ $alt }}</span>
    </div>
    @if ($src)
        <img
            src="{{ $src }}"
            alt="{{ $alt }}"
            loading="{{ $eager ? 'eager' : 'lazy' }}"
            decoding="async"
            referrerpolicy="no-referrer"
            data-fallback-image
            class="absolute inset-0 h-full w-full object-cover transition-transform duration-300 ease-out"
        >
    @endif
</div>
