@props(['itemType', 'itemId', 'label' => 'item'])

<button
    type="button"
    data-save-button="{{ $itemType }}:{{ $itemId }}"
    data-label-save="Save {{ $label }}"
    data-label-remove="Remove {{ $label }} from saved"
    aria-pressed="false"
    aria-label="Save {{ $label }}"
    {{ $attributes->class('inline-flex h-8 w-8 items-center justify-center rounded-full border border-ink-border-strong bg-cream-canvas/95 text-ink transition-colors hover:bg-cream-1 aria-pressed:border-ink aria-pressed:bg-ink aria-pressed:text-cream-canvas [&[aria-pressed=true]_svg]:fill-current') }}
>
    <x-icon name="heart" class="h-3.5 w-3.5" />
</button>
