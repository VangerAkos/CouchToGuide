@extends('layouts.app', ['title' => 'All cities', 'description' => 'Every Balkan city where you can book an in-person local guide on CouchToGuide.'])

@section('content')
    <section class="container-page py-12">
        <div class="flex flex-col justify-between gap-6 md:flex-row md:items-end">
            <x-ui.section-heading eyebrow="Destinations" title="All cities in the Balkans" />

            <form method="GET" action="{{ route('cities.index') }}" role="search" class="flex w-full max-w-[420px] items-center gap-2">
                <label for="cities-q" class="sr-only">Search cities</label>
                <input
                    id="cities-q"
                    type="search"
                    name="q"
                    value="{{ $q }}"
                    maxlength="100"
                    placeholder="Search by city or country…"
                    autocomplete="off"
                    data-city-grid-search
                    class="w-full border border-ink-border-strong bg-cream-canvas px-3 py-2.5 text-[13px] focus:border-ink focus:outline-none"
                >
                <x-ui.button type="submit">
                    <x-icon name="search" class="h-4 w-4" />
                    <span>Search</span>
                </x-ui.button>
            </form>
        </div>

        <p class="mt-8 text-sm text-ink/70 tabular-nums">
            @if ($q !== '')
                {{ $cities->count() }} of {{ $total }} {{ \Illuminate\Support\Str::plural('city', $total) }} match “{{ $q }}”.
                <a href="{{ route('cities.index') }}" class="link-underline font-medium text-ink">Show all cities</a>
            @else
                <span data-city-grid-count>{{ $total }}</span> {{ \Illuminate\Support\Str::plural('city', $total) }}
            @endif
        </p>

        @if ($cities->isEmpty())
            <x-ui.card tone="tone3" class="mt-6 text-center">
                <p class="text-lg font-light">No city matches “{{ $q }}”.</p>
                <p class="mt-2 text-sm text-ink/75">Check the spelling or look through the full list.</p>
                <div class="mt-5">
                    <x-ui.button :href="route('cities.index')" variant="secondary">Show all cities</x-ui.button>
                </div>
            </x-ui.card>
        @else
            <div class="mt-6 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3" data-city-grid>
                @foreach ($cities as $city)
                    <div data-city-grid-item data-search="{{ $city->name }} {{ $city->country }} {{ $city->slug }}">
                        <x-cards.city-card :city="$city" />
                    </div>
                @endforeach
            </div>
            <p data-city-grid-empty hidden class="mt-6 text-sm text-ink/75">No city matches. Try another name.</p>
        @endif
    </section>
@endsection
