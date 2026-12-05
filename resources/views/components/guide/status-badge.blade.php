@props(['status'])

@php
    $status = (string) $status;

    // Filled = settled/positive, outlined = waiting, muted = closed/negative.
    $filled = ['confirmed', 'active', 'paid', 'approved', 'verified', 'live'];
    $muted = ['cancelled', 'refunded', 'rejected', 'disputed', 'removed', 'draft'];

    $classes = match (true) {
        in_array($status, $filled, true) => 'border-ink bg-ink text-cream-canvas',
        in_array($status, $muted, true) => 'border-ink-border bg-transparent text-ink/55',
        default => 'border-ink-border-strong bg-cream-2 text-ink',
    };

    $label = $slot->isNotEmpty() ? $slot : \Illuminate\Support\Str::of($status)->replace('_', ' ')->ucfirst();
@endphp

<span {{ $attributes->class(['inline-flex items-center whitespace-nowrap rounded-full border px-2.5 py-0.5 text-[11px] font-medium', $classes]) }}>{{ $label }}</span>
