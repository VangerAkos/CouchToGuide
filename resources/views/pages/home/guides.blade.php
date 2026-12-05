@if ($featuredGuides->isNotEmpty())
    <section id="guides" class="border-t border-ink-border bg-cream-3 py-14 md:py-20">
        <div class="container-page">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                <x-ui.section-heading eyebrow="Local Hosts" title="Top-rated in-person guides" />
                <a href="{{ url('/search?type=guides') }}" class="link-underline inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap text-sm font-medium">
                    <span>View all {{ $guideTotal }} guides</span>
                    <x-icon name="arrow-right" />
                </a>
            </div>

            <div class="mt-10 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($featuredGuides as $guide)
                    <x-cards.guide-card :guide="$guide" />
                @endforeach
            </div>
        </div>
    </section>
@endif
