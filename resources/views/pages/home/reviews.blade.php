@if ($reviews->isNotEmpty())
    <section class="border-t border-ink-border bg-cream-4 py-14 md:py-20">
        <div class="container-page">
            <x-ui.section-heading eyebrow="Traveler notes" title="Recent walks across the Balkans" class="max-w-2xl" />

            <div class="mt-10 grid grid-cols-1 gap-6 md:grid-cols-2">
                @foreach ($reviews as $review)
                    <x-cards.review-card :review="$review" />
                @endforeach
            </div>
        </div>
    </section>
@endif
