@props(['rating', 'max' => 5])

<div {{ $attributes->class('flex items-center gap-0.5 text-ink') }} role="img" aria-label="{{ $rating }} out of {{ $max }} stars">
    @for ($i = 1; $i <= $max; $i++)
        <x-icon name="star" :class="$i <= round($rating) ? 'h-3.5 w-3.5 fill-ink' : 'h-3.5 w-3.5 text-ink/35'" />
    @endfor
</div>
