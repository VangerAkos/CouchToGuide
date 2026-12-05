@props(['city'])

<a href="{{ url('/city/'.$city['id']) }}" {{ $attributes->class('group block h-full') }}>
    <x-ui.card tone="tone3" :padded="false" class="flex h-full flex-col transition-colors duration-150 group-hover:border-ink/35">
        <x-ui.media-image
            :src="$city['image_url']"
            :alt="$city['name'].', '.$city['country']"
            class="border-x-0 border-t-0"
        />
        <div class="flex flex-1 flex-col justify-between gap-4 p-5 sm:p-6">
            <div>
                <p class="text-[11px] font-medium uppercase tracking-[0.08em] text-ink/65">{{ $city['country'] }}</p>
                <h3 class="mt-1 text-2xl font-normal group-hover:underline">{{ $city['name'] }}</h3>
                <p class="mt-2 text-sm leading-relaxed text-ink/75">{{ $city['tagline'] }}</p>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 border-t border-ink-border pt-4 text-xs text-ink/75 tabular-nums">
                <span>{{ $city['guide_count'] }} in-person guides</span>
                <span class="font-medium text-ink">From €{{ $city['starting_price_per_hour'] }}/hr</span>
            </div>
        </div>
    </x-ui.card>
</a>
