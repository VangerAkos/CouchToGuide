<section class="bg-cream-canvas py-12 md:py-20">
    <div class="container-page">
        <div class="grid grid-cols-1 items-stretch gap-10 lg:grid-cols-12 lg:gap-12">
            <div class="flex flex-col justify-between lg:col-span-7">
                <div>
                    <p class="text-xs font-medium uppercase tracking-[0.1em] text-ink/65">
                        In-person local guides · {{ count($cities) }} European cities
                    </p>
                    <h1 class="mt-4 text-4xl font-light leading-[1.1] tracking-tight sm:text-5xl lg:text-[56px] lg:leading-[1.06]">
                        Skip the couch. Meet a local.
                    </h1>
                    <p class="mt-5 max-w-xl text-base leading-relaxed text-ink/80 md:text-lg">
                        Book vetted local residents face to face for a city walk, an evening concert hall prelude, or a morning inside an iconic venue. Strictly in person—never virtual.
                    </p>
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

            <div class="lg:col-span-5">
                <x-ui.media-image
                    src="https://picsum.photos/seed/ctg-hero-walk/960/760"
                    alt="Travelers meeting a local guide on a sunny European square"
                    aspect="aspect-[4/3] lg:aspect-auto lg:h-full lg:min-h-[360px]"
                    eager
                />
            </div>
        </div>

        <x-search-bar :cities="$cities" class="mt-10" />
    </div>
</section>
