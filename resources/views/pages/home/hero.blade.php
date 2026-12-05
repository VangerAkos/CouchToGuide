@php
    $hero = $contentBlocks['home_hero'] ?? null;
@endphp

<section class="bg-cream-canvas py-12 md:py-20">
    <div class="container-page">
        <div class="grid grid-cols-1 items-stretch gap-10 lg:grid-cols-12 lg:gap-12">
            <div @class(['flex flex-col justify-between', 'lg:col-span-7' => $hero?->image_url, 'lg:col-span-12' => ! $hero?->image_url])>
                <div>
                    <p class="text-xs font-medium uppercase tracking-[0.1em] text-ink/65">
                        In-person local guides across the Balkans · {{ $cityCount }} {{ \Illuminate\Support\Str::plural('city', $cityCount) }}
                    </p>
                    @if ($hero?->title)
                        <h1 class="mt-4 text-4xl font-light leading-[1.1] tracking-tight sm:text-5xl lg:text-[56px] lg:leading-[1.06]">{{ $hero->title }}</h1>
                    @endif
                    @if ($hero?->text)
                        <p class="mt-5 max-w-xl text-base leading-relaxed text-ink/80 md:text-lg">{{ $hero->text }}</p>
                    @endif

                    <div class="mt-7 flex flex-wrap items-center gap-x-4 gap-y-2">
                        <x-ui.button :href="route('match')" size="lg">
                            <x-icon name="compass" class="h-4 w-4" />
                            <span>Match me with a guide</span>
                        </x-ui.button>
                        <span class="text-sm text-ink/70">Six quick questions, one guide who fits.</span>
                    </div>
                </div>

                <ul class="mt-8 flex flex-col gap-3 border-t border-ink-border pt-6 text-sm text-ink/75 sm:flex-row sm:flex-wrap sm:gap-x-6">
                    <li class="inline-flex items-center gap-2">
                        <x-icon name="shield-check" />
                        City & admin-verified guides
                    </li>
                    <li class="inline-flex items-center gap-2">
                        <x-icon name="map-pin" />
                        Clear real-world meeting points
                    </li>
                    <li class="inline-flex items-center gap-2">
                        <x-icon name="users" />
                        Private & small groups only
                    </li>
                </ul>
            </div>

            @if ($hero?->image_url)
                <div class="lg:col-span-5">
                    <x-ui.media-image
                        :src="$hero->image_url"
                        :alt="$hero->title ?? 'CouchToGuide'"
                        aspect="aspect-[4/3] lg:aspect-auto lg:h-full lg:min-h-[360px]"
                        eager
                    />
                </div>
            @endif
        </div>

        <x-search-bar :cities="$allCities" class="mt-10" />
    </div>
</section>
