@extends('layouts.app', ['title' => 'Search', 'description' => 'Search in-person local guides, tours, events and venues.'])

@section('content')
    @php
        $input = 'mt-2 w-full border border-ink-border-strong bg-cream-canvas px-3 py-2.5 text-[13px] focus:border-ink focus:outline-none';
        $label = 'text-[10px] font-medium uppercase tracking-[0.1em] text-ink/65';
        $types = ['guides' => 'Guides', 'tours' => 'Tours', 'events' => 'Events & venues'];
    @endphp

    <section class="container-page py-12">
        <x-ui.section-heading eyebrow="Search" title="Find your in-person guide" />

        <x-ui.card tone="tone1" class="mt-8">
            <form method="GET" action="{{ route('search') }}" role="search" class="grid gap-5 md:grid-cols-2 lg:grid-cols-5 lg:items-end">
                <div class="lg:col-span-2">
                    <label for="filter-q" class="{{ $label }}">Keyword</label>
                    <input id="filter-q" type="text" name="q" value="{{ $q }}" maxlength="100" placeholder="Name, venue, tour..." autocomplete="off" class="{{ $input }}">
                </div>

                <div>
                    <label for="filter-city" class="{{ $label }}">City</label>
                    <select id="filter-city" name="city" class="{{ $input }}">
                        <option value="">All cities</option>
                        @foreach ($cities as $item)
                            <option value="{{ $item->slug }}" @selected($citySlug === $item->slug)>{{ $item->name }}, {{ $item->country }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter-type" class="{{ $label }}">Show</label>
                    <select id="filter-type" name="type" class="{{ $input }}">
                        @foreach ($types as $value => $name)
                            <option value="{{ $value }}" @selected($type === $value)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter-language" class="{{ $label }}">Language</label>
                    <select id="filter-language" name="language" class="{{ $input }}">
                        <option value="">Any language</option>
                        @foreach ($languages as $item)
                            <option value="{{ $item->code }}" @selected($languageCode === $item->code)>{{ $item->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter-date" class="{{ $label }}">Date (events)</label>
                    <input id="filter-date" type="date" name="date" value="{{ $date }}" class="{{ $input }}">
                </div>

                <div class="flex items-center gap-3 md:col-span-2 lg:col-span-4 lg:justify-end">
                    <a href="{{ route('search') }}" class="link-underline text-sm">Clear filters</a>
                    <x-ui.button type="submit">
                        <x-icon name="search" class="h-4 w-4" />
                        <span>Search</span>
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>

        <p class="mt-8 text-sm text-ink/70 tabular-nums">{{ $results->total() }} {{ strtolower($types[$type]) }} found</p>

        @if ($results->isEmpty())
            <x-ui.card tone="tone3" class="mt-6 text-center">
                <p class="text-lg font-light">Nothing matches your search yet.</p>
                <p class="mt-2 text-sm text-ink/75">Try a different city or language, or clear the filters to see everything.</p>
                <div class="mt-5">
                    <x-ui.button :href="route('search', ['type' => $type])" variant="secondary">Clear filters</x-ui.button>
                </div>
            </x-ui.card>
        @elseif ($type === 'guides')
            <div class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($results as $guide)
                    <x-cards.guide-card :guide="$guide" />
                @endforeach
            </div>
        @elseif ($type === 'events')
            <div class="mt-6 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($results as $event)
                    <x-cards.event-card :event="$event" />
                @endforeach
            </div>
        @else
            <div class="mt-6 space-y-6">
                @foreach ($results as $tour)
                    @include('pages.browse.partials.tour-card', ['tour' => $tour, 'showGuide' => true, 'showCity' => true, 'bookLabel' => 'Book'])
                @endforeach
            </div>
        @endif

        @include('guide.partials.pager', ['paginator' => $results])
    </section>
@endsection
