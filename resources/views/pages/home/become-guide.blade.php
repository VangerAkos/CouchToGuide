<section class="border-t border-ink-border bg-cream-1 py-14 md:py-20">
    <div class="container-page">
        <x-ui.card tone="canvas" :padded="false" class="p-6 sm:p-8 md:p-12">
            <div class="flex flex-col items-start justify-between gap-8 md:flex-row md:items-center">
                <div class="max-w-2xl">
                    <p class="eyebrow">Host in your city</p>
                    <h2 class="section-title">Know a neighborhood, concert hall, or craft tradition by heart?</h2>
                    <p class="mt-3 text-base leading-relaxed text-ink/80">
                        Set your own hourly rate, publish exact meeting points, and welcome curious travelers in person on your own schedule.
                    </p>
                </div>
                <x-ui.button :href="url('/become-a-guide')" size="lg" class="w-full sm:w-auto">
                    <span>Become a guide</span>
                    <x-icon name="arrow-right" />
                </x-ui.button>
            </div>
        </x-ui.card>
    </div>
</section>
