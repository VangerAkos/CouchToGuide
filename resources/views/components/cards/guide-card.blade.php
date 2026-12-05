@props(['guide', 'tone' => 'tone1'])

<x-ui.card
    as="article"
    :tone="$tone"
    :padded="false"
    {{ $attributes->class('group relative flex h-full flex-col transition-colors duration-150 hover:border-ink/35') }}
>
    <div class="relative">
        <x-ui.media-image
            :src="$guide['cover_url']"
            :alt="$guide['name'].' in '.$guide['city_name']"
            aspect="aspect-[16/10]"
            class="border-x-0 border-t-0"
        />

        @if ($guide['verified'] || $guide['admin_verified'])
            <div class="absolute left-3 right-14 top-3 flex flex-wrap gap-1.5">
                @if ($guide['verified'])
                    <x-ui.chip variant="ink">
                        <x-icon name="check-circle" class="h-3.5 w-3.5" />
                        Verified
                    </x-ui.chip>
                @endif
                @if ($guide['admin_verified'])
                    <x-ui.chip variant="ink">
                        <x-icon name="shield-check" class="h-3.5 w-3.5" />
                        Verified by Admin
                    </x-ui.chip>
                @endif
            </div>
        @endif

        <x-ui.save-button :item-id="$guide['id']" :label="$guide['name']" class="absolute right-3 top-3 z-10" />
    </div>

    <div class="flex flex-1 flex-col justify-between gap-4 p-5 sm:p-6">
        <div>
            <div class="flex items-start justify-between gap-3">
                <div class="flex min-w-0 items-center gap-3">
                    <x-ui.avatar :src="$guide['avatar_url']" :name="$guide['name']" />
                    <div class="min-w-0">
                        <h3 class="truncate text-lg font-medium leading-snug group-hover:underline">
                            <a href="{{ url('/guide/'.$guide['id']) }}" class="after:absolute after:inset-0 after:content-['']">{{ $guide['name'] }}</a>
                        </h3>
                        <p class="text-xs uppercase tracking-[0.06em] text-ink/65">{{ $guide['city_name'] }}</p>
                    </div>
                </div>
                <div class="flex shrink-0 items-center gap-1 text-sm font-medium tabular-nums">
                    <x-icon name="star" class="h-3.5 w-3.5 fill-ink" />
                    <span>{{ number_format($guide['rating'], 2) }}</span>
                    <span class="text-ink/55">({{ $guide['review_count'] }})</span>
                </div>
            </div>

            <p class="mt-4 line-clamp-2 text-sm leading-relaxed text-ink/80">{{ $guide['bio'] }}</p>
        </div>

        <div class="flex items-center justify-between gap-4 border-t border-ink-border pt-4 text-sm">
            <div class="flex min-w-0 items-center gap-1.5 text-xs text-ink/75">
                <x-icon name="globe" class="h-3.5 w-3.5" />
                <span class="truncate">{{ implode(' · ', $guide['languages']) }}</span>
            </div>
            <div class="shrink-0 font-medium tabular-nums">
                €{{ $guide['price_per_hour'] }}<span class="text-xs font-normal text-ink/65"> / hr</span>
            </div>
        </div>
    </div>
</x-ui.card>
