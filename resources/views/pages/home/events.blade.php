@php
    $eventFilters = [
        'all' => 'All ('.count($eventsVenues).')',
        'Venue' => 'Venues',
        'Event' => 'Events',
    ];
@endphp

<section id="events" class="border-t border-ink-border bg-cream-canvas py-14 md:py-20" data-filter-group>
    <div class="container-page">
        <div class="flex flex-col justify-between gap-6 md:flex-row md:items-end">
            <x-ui.section-heading eyebrow="Events & Venues" title="Meet a guide right at the entrance" />

            <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter events and venues">
                @foreach ($eventFilters as $value => $label)
                    <x-ui.chip button data-filter-value="{{ $value }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
                        {{ $label }}
                    </x-ui.chip>
                @endforeach
            </div>
        </div>

        <div class="mt-10 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($eventsVenues as $event)
                <x-cards.event-card :event="$event" data-filter-item="{{ $event['kind'] }}" />
            @endforeach
        </div>
    </div>
</section>
