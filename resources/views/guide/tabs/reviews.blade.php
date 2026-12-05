@php
    $reviews = $db->table('reviews')
        ->join('users as travelers', 'travelers.id', '=', 'reviews.traveler_id')
        ->join('bookings', 'bookings.id', '=', 'reviews.booking_id')
        ->leftJoin('tours', 'tours.id', '=', 'bookings.tour_id')
        ->leftJoin('venues_events', 'venues_events.id', '=', 'bookings.venue_event_id')
        ->where('reviews.guide_id', $guide->id)
        ->where('reviews.status', 'visible')
        ->select(
            'reviews.*',
            'travelers.name as traveler_name',
            'travelers.avatar_url as traveler_avatar',
            'bookings.booking_date',
            'tours.title as tour_title',
            'venues_events.name as venue_event_name',
        )
        ->orderByDesc('reviews.created_at')
        ->paginate(8)
        ->withQueryString();
@endphp

<x-guide.page-heading eyebrow="Feedback" heading="Traveler Reviews">
    @if ((int) $guide->review_count > 0)
        <div class="flex items-center gap-2 text-sm">
            <x-guide.stars :rating="(float) $guide->rating_avg" />
            <span class="tabular-nums">{{ number_format((float) $guide->rating_avg, 2) }}</span>
            <span class="text-ink/60">· {{ $guide->review_count }} {{ \Illuminate\Support\Str::plural('review', (int) $guide->review_count) }}</span>
        </div>
    @endif
</x-guide.page-heading>

<div class="mt-6 space-y-4">
    @forelse ($reviews as $review)
        <x-ui.card as="article" :padded="false" class="p-5">
            <div class="flex items-start justify-between gap-4">
                <x-guide.stars :rating="(int) $review->rating" />
                <p class="text-[11px] text-ink/60">{{ \Illuminate\Support\Carbon::parse($review->created_at)->format('F Y') }}</p>
            </div>

            <h2 class="mt-3 text-base font-normal">{{ $review->tour_title ?? $review->venue_event_name ?? 'Private booking' }}</h2>

            @if ($review->comment)
                <p class="mt-2 text-[13px] leading-relaxed text-ink/80">“{{ $review->comment }}”</p>
            @else
                <p class="mt-2 text-[13px] italic text-ink/55">Rated without a written comment.</p>
            @endif

            <p class="mt-2 text-[11px] text-ink/60">{{ $review->traveler_name }} · Tour on {{ $review->booking_date }}</p>

            <div class="mt-4 border-t border-ink-border pt-3">
                @if ($review->guide_reply)
                    <p class="text-[10px] font-medium uppercase tracking-[0.1em] text-ink/65">Your reply</p>
                    <p class="mt-1 text-[13px] leading-relaxed">{{ $review->guide_reply }}</p>
                @else
                    <details class="group">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-3">
                            <span class="text-[11px] text-ink/60">You haven't replied yet.</span>
                            <span class="rounded-full border border-ink-border-strong px-4 py-2 text-sm font-medium hover:bg-cream-4 group-open:hidden">Reply</span>
                        </summary>
                        <form method="POST" action="{{ route('guide.reviews.reply', $review->id) }}" class="mt-3">
                            @csrf
                            <label for="reply-{{ $review->id }}" class="sr-only">Your reply to {{ $review->traveler_name }}</label>
                            <textarea id="reply-{{ $review->id }}" name="guide_reply" rows="3" required maxlength="2000" placeholder="Write a public reply…" class="w-full resize-y border border-ink-border-strong bg-cream-canvas px-3 py-2.5 text-[13px] leading-relaxed focus:border-ink focus:outline-none"></textarea>
                            <x-ui.button type="submit" size="sm" class="mt-2">Post reply</x-ui.button>
                        </form>
                    </details>
                @endif
            </div>
        </x-ui.card>
    @empty
        <x-ui.card class="text-center">
            <x-icon name="star" class="mx-auto h-5 w-5" />
            <p class="mt-3 text-sm text-ink/70">No reviews yet. They appear here after travelers rate a completed tour.</p>
        </x-ui.card>
    @endforelse
</div>

@include('guide.partials.pager', ['paginator' => $reviews])
