@props(['review'])

<x-ui.card as="article" tone="tone3" {{ $attributes->class('flex flex-col justify-between gap-6') }}>
    <div>
        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
            <x-ui.rating-stars :rating="$review['rating']" />
            <span class="text-xs text-ink/65">{{ $review['city_name'] }} · {{ $review['date'] }}</span>
        </div>
        <h3 class="mt-4 text-lg font-medium">{{ $review['title'] }}</h3>
        <blockquote class="mt-2 text-sm leading-relaxed text-ink/80">“{{ $review['comment'] }}”</blockquote>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-ink-border pt-4 text-xs">
        <p>
            <span class="font-medium">{{ $review['author_name'] }}</span>
            <span class="text-ink/65"> · {{ $review['author_origin'] }}</span>
        </p>
        @if ($review['guide'])
            <a href="{{ url('/guide/'.$review['guide']['id']) }}" class="inline-flex items-center gap-2 font-medium hover:underline">
                <x-ui.avatar :src="$review['guide']['avatar_url']" :name="$review['guide']['name']" size="sm" />
                <span>{{ $review['guide']['name'] }}</span>
            </a>
        @endif
    </div>
</x-ui.card>
