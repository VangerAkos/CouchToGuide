@php
    $steps = [
        [
            'icon' => 'map-pin',
            'title' => 'Pick a city, event, or venue',
            'text' => 'Search by destination, concert hall, museum, or neighborhood walk and select the date you will actually be on the ground.',
        ],
        [
            'icon' => 'check-circle',
            'title' => 'Choose a verified local guide',
            'text' => 'Compare hourly rates, spoken languages, and specialties—from architects and archaeologists to neighborhood bakers.',
        ],
        [
            'icon' => 'calendar-check',
            'title' => 'Meet in person and explore',
            'text' => 'Receive an exact street-level meeting point upon confirmation. Show up, shake hands, and experience the city at human pace.',
        ],
    ];
@endphp

<section id="how-it-works" class="border-t border-ink-border bg-cream-2 py-14 md:py-20">
    <div class="container-page">
        <x-ui.section-heading eyebrow="How it works" title="From booking to handshake in three calm steps" class="max-w-2xl" />

        <ol class="mt-10 grid grid-cols-1 gap-6 md:grid-cols-3">
            @foreach ($steps as $step)
                <x-ui.card as="li" tone="tone3" class="flex flex-col justify-between gap-6">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium uppercase tracking-[0.1em] text-ink/60 tabular-nums">
                            Step {{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}
                        </span>
                        <x-icon :name="$step['icon']" class="h-4 w-4 text-ink/75" />
                    </div>
                    <div>
                        <h3 class="text-xl font-medium">{{ $step['title'] }}</h3>
                        <p class="mt-2.5 text-sm leading-relaxed text-ink/75">{{ $step['text'] }}</p>
                    </div>
                </x-ui.card>
            @endforeach
        </ol>
    </div>
</section>
