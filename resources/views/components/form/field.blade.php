@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null])

@php
    $id = $attributes->get('id', 'field-'.$name);
    $hasError = $errors->has($name);
@endphp

<div {{ $attributes->only('class') }}>
    <div class="flex items-center justify-between gap-3">
        <label for="{{ $id }}" class="block text-[11px] font-medium uppercase tracking-[0.08em] text-ink/65">{{ $label }}</label>
        {{ $labelAction ?? '' }}
    </div>
    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
        {{ $attributes->except(['class', 'id'])->class([
            'mt-1.5 w-full border bg-cream-canvas px-3.5 py-2.5 text-base text-ink placeholder:text-ink/45 transition-colors focus:border-ink focus:outline-none sm:text-sm',
            'border-ink-border-strong' => ! $hasError,
            'border-red-800/70' => $hasError,
        ]) }}
    >
    @if ($hasError)
        <p id="{{ $id }}-error" class="mt-1.5 text-xs text-red-900">{{ $errors->first($name) }}</p>
    @elseif ($hint)
        <p class="mt-1.5 text-xs text-ink/60">{{ $hint }}</p>
    @endif
</div>
