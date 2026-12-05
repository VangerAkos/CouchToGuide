@if ($cities->isNotEmpty())
    <section id="destinations" class="border-t border-ink-border bg-cream-1 py-14 md:py-20">
        <div class="container-page">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                <x-ui.section-heading eyebrow="Destinations" title="Popular Balkan cities to walk with a local" />
                <a href="{{ route('cities.index') }}" class="link-underline inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap text-sm font-medium">
                    <span>Explore all destinations</span>
                    <x-icon name="arrow-right" />
                </a>
            </div>

            <div class="mt-10 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($cities as $city)
                    <x-cards.city-card :city="$city" />
                @endforeach
            </div>
        </div>
    </section>
@endif
