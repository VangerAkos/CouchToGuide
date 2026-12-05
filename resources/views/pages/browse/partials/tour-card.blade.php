@php
    $showGuide = $showGuide ?? false;
    $showCity = $showCity ?? false;
    $bookLabel = $bookLabel ?? 'Book this tour';
@endphp

<x-ui.card as="article" tone="tone1" :padded="false" class="flex flex-col sm:flex-row">
    <x-ui.media-image
        :src="$tour->cover_url"
        :alt="$tour->title"
        class="border-0 border-b sm:w-64 sm:shrink-0 sm:border-b-0 sm:border-r"
    />

    <div class="flex flex-1 flex-col justify-between gap-5 p-5 sm:p-6">
        <div>
            @if ($showCity && $tour->city)
                <p class="eyebrow">
                    <a href="{{ route('cities.show', $tour->city->slug) }}" class="hover:underline">{{ $tour->city->name }}</a>
                </p>
            @endif
            <h3 class="mt-1 text-xl font-normal leading-snug">{{ $tour->title }}</h3>

            @if ($showGuide && $tour->guide?->user)
                <a href="{{ route('guides.show', $tour->guide_id) }}" class="mt-3 inline-flex items-center gap-2 text-sm text-ink/75 hover:underline">
                    <x-ui.avatar :src="$tour->guide->user->avatar_url" :name="$tour->guide->user->name" size="sm" />
                    <span>with {{ $tour->guide->user->name }}</span>
                </a>
            @endif

            @if ($tour->description)
                <p class="mt-3 line-clamp-3 text-sm leading-relaxed text-ink/80">{{ $tour->description }}</p>
            @endif

            <dl class="mt-4 flex flex-wrap gap-x-5 gap-y-2 text-xs text-ink/75">
                <div class="flex items-center gap-1.5">
                    <dt class="sr-only">Duration</dt>
                    <x-icon name="clock" class="h-3.5 w-3.5" />
                    <dd>{{ $tour->duration_label }}</dd>
                </div>
                <div class="flex items-center gap-1.5">
                    <dt class="sr-only">Group size</dt>
                    <x-icon name="users" class="h-3.5 w-3.5" />
                    <dd>Up to {{ $tour->max_group_size }}</dd>
                </div>
                @if ($tour->meeting_point_name)
                    <div class="flex items-center gap-1.5">
                        <dt class="sr-only">Meeting point</dt>
                        <x-icon name="map-pin" class="h-3.5 w-3.5" />
                        <dd>{{ $tour->meeting_point_name }}</dd>
                    </div>
                @endif
            </dl>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-4 border-t border-ink-border pt-4">
            <div>
                <p class="text-xl font-light tabular-nums">{{ $tour->total_label }}</p>
                <p class="text-[11px] text-ink/65">for the whole tour</p>
            </div>
            <x-ui.button :href="route('bookings.create', $tour->id)">{{ $bookLabel }}</x-ui.button>
        </div>
    </div>
</x-ui.card>
