@props(['event'])

<a href="{{ url('/event/'.$event['id']) }}" {{ $attributes->class('group block h-full') }}>
    <x-ui.card tone="tone2" :padded="false" class="flex h-full flex-col transition-colors duration-150 group-hover:border-ink/35">
        <x-ui.media-image
            :src="$event['image_url']"
            :alt="$event['title']"
            class="border-x-0 border-t-0"
        />
        <div class="flex flex-1 flex-col justify-between gap-4 p-5">
            <div>
                <div class="flex items-center justify-between gap-2 text-[11px] font-medium uppercase tracking-[0.08em] text-ink/65">
                    <span>{{ $event['city_name'] }} · {{ $event['kind'] }}</span>
                    <span class="inline-flex items-center gap-1 text-ink tabular-nums">
                        <x-icon name="star" class="h-3 w-3 fill-ink" />
                        <span class="sr-only">Rating</span>
                        {{ number_format($event['rating'], 1) }}
                    </span>
                </div>
                <h3 class="mt-2 text-base font-medium leading-snug group-hover:underline">{{ $event['title'] }}</h3>
                <p class="mt-2 text-xs text-ink/70">{{ $event['date_label'] }}</p>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 border-t border-ink-border pt-3.5 text-xs text-ink/75 tabular-nums">
                <span>{{ $event['guide_count'] }} guides ready</span>
                <span class="text-sm font-medium text-ink">From €{{ $event['starting_price'] }}</span>
            </div>
        </div>
    </x-ui.card>
</a>
