@props(['tone' => 'tone1', 'padded' => true, 'as' => 'div'])

@php
    $tones = [
        'canvas' => 'bg-cream-canvas',
        'tone1' => 'bg-cream-1',
        'tone2' => 'bg-cream-2',
        'tone3' => 'bg-cream-3',
        'tone4' => 'bg-cream-4',
    ];
@endphp

<{{ $as }} {{ $attributes->class(['border border-ink-border', $tones[$tone], 'p-6' => $padded]) }}>
    {{ $slot }}
</{{ $as }}>
