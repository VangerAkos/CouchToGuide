@props(['rating', 'max' => 5])

<div {{ $attributes->class('flex items-center gap-1 text-ink') }} role="img" aria-label="{{ $rating }} out of {{ $max }} stars">
    @for ($i = 0; $i < $rating; $i++)
        <x-icon name="star" class="h-3.5 w-3.5 fill-ink" />
    @endfor
</div>
