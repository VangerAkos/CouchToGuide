@extends('layouts.app', ['title' => $city->name, 'description' => \Illuminate\Support\Str::limit((string) $city->description, 155)])

@section('content')
    <section class="container-page py-12">
        <div class="grid items-center gap-8 lg:grid-cols-2">
            <div>
                <p class="eyebrow">{{ $city->country }}</p>
                <h1 class="mt-2 text-4xl font-light md:text-5xl">{{ $city->name }}</h1>
                @if ($city->description)
                    <p class="mt-5 max-w-xl whitespace-pre-line text-sm leading-relaxed text-ink/80">{{ $city->description }}</p>
                @endif
            </div>
            <x-ui.media-image :src="$city->hero_image_url" :alt="$city->name.', '.$city->country" aspect="aspect-[16/10]" :eager="true" />
        </div>
    </section>

    <section id="guides" class="border-t border-ink-border bg-cream-3 py-12">
        <div class="container-page">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                <x-ui.section-heading eyebrow="Local Hosts" title="Guides in {{ $city->name }}" />
                <a href="{{ route('search', ['city' => $city->slug, 'type' => 'guides']) }}" class="link-underline inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap text-sm font-medium">
                    <span>See all</span>
                    <x-icon name="arrow-right" />
                </a>
            </div>

            @if ($guides->isEmpty())
                <x-ui.card tone="tone1" class="mt-8 text-center">
                    <p class="text-sm text-ink/75">No guides are available in {{ $city->name }} yet.</p>
                </x-ui.card>
            @else
                <div class="mt-8 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($guides as $guide)
                        <x-cards.guide-card :guide="$guide" />
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <section id="events" class="border-t border-ink-border py-12">
        <div class="container-page">
            <x-ui.section-heading eyebrow="Events & Venues" title="Events & venues" />

            @if ($events->isEmpty())
                <x-ui.card tone="tone3" class="mt-8 text-center">
                    <p class="text-sm text-ink/75">No events or venues listed in {{ $city->name }} yet.</p>
                </x-ui.card>
            @else
                <div class="mt-8 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($events as $event)
                        <x-cards.event-card :event="$event" />
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
