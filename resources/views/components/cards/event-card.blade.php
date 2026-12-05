@props(['event'])

@php
    $startDate = $event->start_date ? \Illuminate\Support\Carbon::parse($event->start_date) : null;
    $endDate = $event->end_date ? \Illuminate\Support\Carbon::parse($event->end_date) : null;

    $dateLabel = match (true) {
        $startDate && $endDate && ! $startDate->isSameDay($endDate) => $startDate->format('M j').' – '.$endDate->format('M j, Y'),
        (bool) $startDate => $startDate->format('D, M j, Y'),
        default => 'Open year-round',
    };
@endphp

<a href="{{ url('/event/'.$event->id) }}" {{ $attributes->class('group block h-full') }}>
    <x-ui.card tone="tone2" :padded="false" class="flex h-full flex-col transition-colors duration-150 group-hover:border-ink/35">
        <x-ui.media-image
            :src="$event->image_url"
            :alt="$event->name"
            class="border-x-0 border-t-0"
        />
        <div class="flex flex-1 flex-col justify-between gap-4 p-5">
            <div>
                <p class="text-[11px] font-medium uppercase tracking-[0.08em] text-ink/65">
                    {{ $event->city?->name }} · {{ ucfirst($event->type) }}
                </p>
                <h3 class="mt-2 text-base font-medium leading-snug group-hover:underline">{{ $event->name }}</h3>
                <p class="mt-2 text-xs text-ink/70">{{ $dateLabel }}</p>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 border-t border-ink-border pt-3.5 text-xs text-ink/75 tabular-nums">
                <span>{{ $event->tours_count ?? 0 }} tours available</span>
                @if ($event->tours_min_price_per_hour)
                    <span class="text-sm font-medium text-ink">From €{{ (float) $event->tours_min_price_per_hour + 0 }}/hr</span>
                @endif
            </div>
        </div>
    </x-ui.card>
</a>
