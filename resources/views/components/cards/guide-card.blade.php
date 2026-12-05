@props(['guide', 'tone' => 'tone1'])

@php
    $name = $guide->user?->name ?? '';
    $cityName = $guide->city?->name;
    $languages = $guide->languages?->pluck('name')->implode(' · ');
@endphp

<x-ui.card
    as="article"
    :tone="$tone"
    :padded="false"
    {{ $attributes->class('group relative flex h-full flex-col transition-colors duration-150 hover:border-ink/35') }}
>
    <div class="relative">
        <x-ui.media-image
            :src="$guide->city?->hero_image_url"
            :alt="trim($name.' in '.$cityName)"
            aspect="aspect-[16/10]"
            class="border-x-0 border-t-0"
        />

        @if ($guide->verified || $guide->verified_by_admin)
            <div class="absolute left-3 right-14 top-3 flex flex-wrap gap-1.5">
                @if ($guide->verified)
                    <x-ui.chip variant="ink">
                        <x-icon name="check-circle" class="h-3.5 w-3.5" />
                        Verified
                    </x-ui.chip>
                @endif
                @if ($guide->verified_by_admin)
                    <x-ui.chip variant="ink">
                        <x-icon name="shield-check" class="h-3.5 w-3.5" />
                        Verified by Admin
                    </x-ui.chip>
                @endif
            </div>
        @endif

        <x-ui.save-button item-type="guide" :item-id="$guide->id" :label="$name" class="absolute right-3 top-3 z-10" />
    </div>

    <div class="flex flex-1 flex-col justify-between gap-4 p-5 sm:p-6">
        <div>
            <div class="flex items-start justify-between gap-3">
                <div class="flex min-w-0 items-center gap-3">
                    <x-ui.avatar :src="$guide->user?->avatar_url" :name="$name" />
                    <div class="min-w-0">
                        <h3 class="truncate text-lg font-medium leading-snug group-hover:underline">
                            <a href="{{ url('/guide/'.$guide->id) }}" class="after:absolute after:inset-0 after:content-['']">{{ $name }}</a>
                        </h3>
                        @if ($cityName)
                            <p class="text-xs uppercase tracking-[0.06em] text-ink/65">{{ $cityName }}</p>
                        @endif
                    </div>
                </div>
                @if ($guide->review_count)
                    <div class="flex shrink-0 items-center gap-1 text-sm font-medium tabular-nums">
                        <x-icon name="star" class="h-3.5 w-3.5 fill-ink" />
                        <span>{{ number_format((float) $guide->rating_avg, 2) }}</span>
                        <span class="text-ink/55">({{ $guide->review_count }})</span>
                    </div>
                @endif
            </div>

            @if ($guide->bio)
                <p class="mt-4 line-clamp-2 text-sm leading-relaxed text-ink/80">{{ $guide->bio }}</p>
            @endif
        </div>

        <div class="flex items-center justify-between gap-4 border-t border-ink-border pt-4 text-sm">
            <div class="flex min-w-0 items-center gap-1.5 text-xs text-ink/75">
                @if ($languages)
                    <x-icon name="globe" class="h-3.5 w-3.5" />
                    <span class="truncate">{{ $languages }}</span>
                @endif
            </div>
            <div class="shrink-0 font-medium tabular-nums">
                €{{ (float) $guide->price_per_hour + 0 }}<span class="text-xs font-normal text-ink/65"> / hr</span>
            </div>
        </div>
    </div>
</x-ui.card>
