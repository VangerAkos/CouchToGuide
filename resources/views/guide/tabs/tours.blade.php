@php
    $statusOrder = ['active' => 0, 'paused' => 1, 'draft' => 2];

    $tours = $db->table('tours')
        ->leftJoin('cities', 'cities.id', '=', 'tours.city_id')
        ->leftJoin('venues_events', 'venues_events.id', '=', 'tours.venue_event_id')
        ->where('tours.guide_id', $guide->id)
        ->select('tours.*', 'cities.name as city_name', 'venues_events.name as venue_event_name')
        ->selectSub(
            $db->table('tour_images')
                ->select('url')
                ->whereColumn('tour_images.tour_id', 'tours.id')
                ->orderBy('sort_order')
                ->limit(1),
            'cover_url'
        )
        ->orderByDesc('tours.created_at')
        ->get()
        ->sortBy(fn ($tour) => $statusOrder[$tour->status] ?? 9)
        ->values();

    $editId = request()->query('edit');
    $editing = is_numeric($editId) ? $tours->firstWhere('id', (int) $editId) : null;
    $showForm = $editing !== null || request()->query('new') !== null || old('title') !== null;

    $formatDuration = function (int $minutes): string {
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return trim(($hours ? $hours.'h ' : '').($rest ? $rest.'m' : ''));
    };
@endphp

@if ($showForm)
    @include('guide.partials.tour-form', ['tour' => $editing])
@else
<x-guide.page-heading eyebrow="Listings" heading="My Tours">
    <x-ui.button size="sm" :href="$tabUrl('tours', ['new' => 1])">
        <x-icon name="plus" class="h-3.5 w-3.5" />
        Add new tour
    </x-ui.button>
</x-guide.page-heading>

@if ($tours->isEmpty())
    <x-ui.card class="mt-6 text-center">
        <x-icon name="map-pin" class="mx-auto h-5 w-5" />
        <p class="mt-3 text-sm text-ink/70">You haven't created any tours yet.</p>
    </x-ui.card>
@else
    <div class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-2">
        @foreach ($tours as $tour)
            <x-ui.card as="article" :padded="false" class="flex flex-col">
                @if ($tour->cover_url)
                    <x-ui.media-image :src="$tour->cover_url" :alt="$tour->title" aspect="aspect-[16/9]" class="border-x-0 border-t-0" />
                @else
                    <div class="flex aspect-[16/9] items-center justify-center border-b border-ink-border bg-cream-2 text-xs text-ink/60">No photos yet</div>
                @endif

                <div class="flex flex-1 flex-col p-5">
                    <div class="flex items-start justify-between gap-3">
                        <p class="text-[10px] font-medium uppercase tracking-[0.1em] text-ink/65">
                            {{ $tour->city_name }} · {{ $formatDuration((int) $tour->duration_minutes) }} · Up to {{ $tour->max_group_size }}
                        </p>
                        <x-guide.status-badge :status="$tour->status" />
                    </div>

                    <h2 class="mt-2 text-lg font-normal leading-snug">{{ $tour->title }}</h2>
                    <p class="mt-2 line-clamp-2 text-[13px] leading-relaxed text-ink/75">{{ $tour->description }}</p>
                    <p class="mt-2 text-[11px] text-ink/60">Meeting point: {{ $tour->meeting_point_name }}</p>
                    @if ($tour->venue_event_name)
                        <p class="mt-0.5 text-[11px] text-ink/60">Linked to: {{ $tour->venue_event_name }}</p>
                    @endif
                </div>

                <div class="flex items-center justify-between gap-3 border-t border-ink-border px-5 py-4">
                    <p class="text-base tabular-nums">
                        {{ $money((float) $tour->price_per_hour * (int) $tour->duration_minutes / 60) }}
                        <span class="text-[11px] text-ink/55">/ tour · {{ $money($tour->price_per_hour) }}/h</span>
                    </p>
                    <div class="flex gap-2">
                        <x-ui.button size="sm" variant="outline" :href="$tabUrl('tours', ['edit' => $tour->id])">
                            <x-icon name="pencil" class="h-3.5 w-3.5" />
                            Edit
                        </x-ui.button>
                        <form method="POST" action="{{ route('guide.tours.status', $tour->id) }}">
                            @csrf
                            <input type="hidden" name="status" value="{{ $tour->status === 'active' ? 'paused' : 'active' }}">
                            <x-ui.button type="submit" size="sm" variant="outline">
                                @if ($tour->status === 'active')
                                    <x-icon name="pause-circle" class="h-3.5 w-3.5" />
                                    Pause
                                @else
                                    <x-icon name="play-circle" class="h-3.5 w-3.5" />
                                    {{ $tour->status === 'draft' ? 'Publish' : 'Resume' }}
                                @endif
                            </x-ui.button>
                        </form>
                    </div>
                </div>
            </x-ui.card>
        @endforeach
    </div>
@endif
@endif
