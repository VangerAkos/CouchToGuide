@props(['review'])

<x-ui.card as="article" tone="tone3" {{ $attributes->class('flex flex-col justify-between gap-6') }}>
    <div>
        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
            <x-ui.rating-stars :rating="(int) $review->rating" />
            <time datetime="{{ $review->created_at?->toDateString() }}" class="text-xs text-ink/65">{{ $review->created_at?->format('F Y') }}</time>
        </div>
        <blockquote class="mt-4 text-sm leading-relaxed text-ink/80">“{{ $review->comment }}”</blockquote>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-ink-border pt-4 text-xs">
        <p class="font-medium">{{ $review->traveler?->name }}</p>
        @if ($review->guide?->user)
            <a href="{{ url('/guide/'.$review->guide_id) }}" class="inline-flex items-center gap-2 font-medium hover:underline">
                <x-ui.avatar :src="$review->guide->user->avatar_url" :name="$review->guide->user->name" size="sm" />
                <span>{{ $review->guide->user->name }}</span>
            </a>
        @endif
    </div>
</x-ui.card>
