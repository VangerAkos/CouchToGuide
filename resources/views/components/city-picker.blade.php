@props([
    'cities' => [],
    'value' => '',
    'id' => 'city-picker',
    'inputClass' => '',
    'placeholder' => 'All cities — type to search',
])

{{-- A text box that searches the city list while typing. Without JavaScript it is a plain text box: the server matches the typed text against city names. --}}
<div data-city-picker class="relative w-full">
    <input
        type="text"
        name="city"
        id="{{ $id }}"
        value="{{ $value }}"
        placeholder="{{ $placeholder }}"
        maxlength="100"
        autocomplete="off"
        role="combobox"
        aria-autocomplete="list"
        aria-expanded="false"
        aria-controls="{{ $id }}-list"
        data-city-input
        class="{{ $inputClass }}"
    >

    <ul
        id="{{ $id }}-list"
        role="listbox"
        aria-label="Cities"
        data-city-list
        hidden
        class="absolute left-0 top-full z-40 mt-2 max-h-72 w-full min-w-[260px] overflow-y-auto border border-ink-border-strong bg-cream-canvas py-1 text-left shadow-lg"
    >
        <li role="option" id="{{ $id }}-opt-all" data-city-option data-value="" data-search="" class="cursor-pointer px-4 py-2 text-sm font-medium hover:bg-cream-1 aria-selected:bg-cream-2">
            All cities
        </li>
        @foreach ($cities as $item)
            <li
                role="option"
                id="{{ $id }}-opt-{{ $item->slug }}"
                data-city-option
                data-value="{{ $item->name }}"
                data-search="{{ $item->name }} {{ $item->country }} {{ $item->slug }}"
                class="flex cursor-pointer items-baseline justify-between gap-3 px-4 py-2 text-sm hover:bg-cream-1 aria-selected:bg-cream-2"
            >
                <span class="font-medium">{{ $item->name }}</span>
                <span class="shrink-0 text-xs text-ink/60">{{ $item->country }}</span>
            </li>
        @endforeach
        <li data-city-empty hidden class="px-4 py-2 text-sm text-ink/60">No city matches. Try another name.</li>
    </ul>
</div>
