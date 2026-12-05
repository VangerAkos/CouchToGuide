@props(['name', 'label', 'checked' => false])

<label {{ $attributes->only('class')->class('inline-flex cursor-pointer items-center gap-2.5 text-sm text-ink/80') }}>
    <input
        type="checkbox"
        name="{{ $name }}"
        value="1"
        @checked(old($name, $checked))
        {{ $attributes->except('class') }}
        class="h-4 w-4 cursor-pointer border-ink-border-strong accent-ink"
    >
    <span>{{ $label }}</span>
</label>
