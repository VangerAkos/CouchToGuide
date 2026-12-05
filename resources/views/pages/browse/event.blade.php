@extends('layouts.app', ['title' => $event->name, 'description' => \Illuminate\Support\Str::limit((string) $event->description, 155)])

@section('content')
    @php
        $typeLabel = ucfirst($event->type);
        $dates = null;
        if ($event->start_date && $event->end_date) {
            $dates = $event->start_date->format('M j, Y').' – '.$event->end_date->format('M j, Y');
        } elseif ($event->start_date) {
            $dates = $event->start_date->format('M j, Y');
        }
    @endphp

    <section class="container-page py-12">
        <div class="grid items-start gap-8 lg:grid-cols-2">
            <x-ui.media-image :src="$event->image_url" :alt="$event->name" aspect="aspect-[16/10]" :eager="true" />

            <div>
                <p class="eyebrow">{{ $typeLabel }}</p>
                <h1 class="mt-2 text-4xl font-light">{{ $event->name }}</h1>

                <dl class="mt-6 space-y-3 border-t border-ink-border pt-5 text-sm">
                    @if ($event->city)
                        <div class="flex justify-between gap-4">
                            <dt class="text-ink/65">City</dt>
                            <dd class="text-right"><a href="{{ route('cities.show', $event->city->slug) }}" class="link-underline">{{ $event->city->name }}, {{ $event->city->country }}</a></dd>
                        </div>
                    @endif
                    @if ($event->address)
                        <div class="flex justify-between gap-4">
                            <dt class="text-ink/65">Address</dt>
                            <dd class="text-right">{{ $event->address }}</dd>
                        </div>
                    @endif
                    @if ($dates)
                        <div class="flex justify-between gap-4">
                            <dt class="text-ink/65">Dates</dt>
                            <dd class="text-right tabular-nums">{{ $dates }}</dd>
                        </div>
                    @endif
                </dl>

                @if ($event->description)
                    <p class="mt-6 whitespace-pre-line text-sm leading-relaxed text-ink/80">{{ $event->description }}</p>
                @endif
            </div>
        </div>
    </section>

    <section id="tours" class="border-t border-ink-border bg-cream-3 py-12">
        <div class="container-page">
            <x-ui.section-heading eyebrow="Experiences" title="Tours for this {{ strtolower($typeLabel) }}" />

            @if ($tours->isEmpty())
                <x-ui.card tone="tone1" class="mt-8 text-center">
                    <p class="text-sm text-ink/75">No tours are available for this {{ strtolower($typeLabel) }} yet.</p>
                </x-ui.card>
            @else
                <div class="mt-8 space-y-6">
                    @foreach ($tours as $tour)
                        @include('pages.browse.partials.tour-card', ['tour' => $tour, 'showGuide' => true])
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    @if ($guides->isNotEmpty())
        <section id="guides" class="border-t border-ink-border py-12">
            <div class="container-page">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                    <x-ui.section-heading eyebrow="Local Hosts" title="Guides in {{ $event->city?->name }}" />
                    @if ($event->city)
                        <a href="{{ route('search', ['city' => $event->city->slug, 'type' => 'guides']) }}" class="link-underline inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap text-sm font-medium">
                            <span>See all</span>
                            <x-icon name="arrow-right" />
                        </a>
                    @endif
                </div>
                <div class="mt-8 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($guides as $guide)
                        <x-cards.guide-card :guide="$guide" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
