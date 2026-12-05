@props(['eyebrow', 'heading'])

<div {{ $attributes->class('flex flex-wrap items-end justify-between gap-4') }}>
    <div>
        <p class="text-[10px] font-medium uppercase tracking-[0.1em] text-ink/65">{{ $eyebrow }}</p>
        <h1 class="mt-1.5 text-[26px] font-light leading-tight tracking-tight">{{ $heading }}</h1>
    </div>
    @if ($slot->isNotEmpty())
        <div class="flex flex-wrap items-center gap-2">{{ $slot }}</div>
    @endif
</div>
