@php
    $pillars = [
        ['tone' => 'tone1', 'title' => '100% On-Site', 'text' => 'Every listing requires a confirmed physical meeting point in the city.'],
        ['tone' => 'tone2', 'title' => 'Live Pacing', 'text' => 'Pause at a bookshop or linger inside a gallery—your guide adapts in real time.'],
        ['tone' => 'tone4', 'title' => 'Local Standard', 'text' => 'Verified hosts match their city by IP, and Admin-verified guides complete a video chat and onboarding tasks.'],
    ];
@endphp

@php
    $whyImage = ($contentBlocks['home_why_in_person'] ?? null)?->image_url;
@endphp

<section class="border-t border-ink-border bg-cream-canvas py-14 md:py-20">
    <div class="container-page">
        <div class="grid grid-cols-1 items-stretch gap-10 lg:grid-cols-12 lg:gap-12">
            @if ($whyImage)
                <div class="lg:col-span-5">
                    <x-ui.media-image
                        :src="$whyImage"
                        alt="Local guide meeting travelers in person"
                        aspect="aspect-square sm:aspect-[16/10] lg:aspect-auto lg:h-full lg:min-h-[420px]"
                    />
                </div>
            @endif

            <div @class(['flex flex-col justify-center', 'lg:col-span-7' => $whyImage, 'lg:col-span-12 lg:max-w-4xl' => ! $whyImage])>
                <p class="eyebrow">Why in-person only</p>
                <h2 class="section-title mt-3">No webcams. No audio loops. Just real presence.</h2>
                <p class="mt-4 text-base leading-relaxed text-ink/80">
                    Cities happen in side alleys, bakery doorways, and unplanned detours when rain starts or a courtyard gate happens to be open. CouchToGuide exists exclusively for in-person encounters across the Balkans.
                </p>

                <div class="mt-8 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    @foreach ($pillars as $pillar)
                        <x-ui.card :tone="$pillar['tone']" :padded="false" class="p-5">
                            <p class="text-sm font-medium">{{ $pillar['title'] }}</p>
                            <p class="mt-1.5 text-xs leading-relaxed text-ink/75">{{ $pillar['text'] }}</p>
                        </x-ui.card>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>
