@props(['cities' => [], 'city' => '', 'query' => '', 'date' => ''])

<form
    action="{{ url('/search') }}"
    method="GET"
    role="search"
    {{ $attributes->class('w-full rounded-3xl border border-ink-border-strong bg-cream-1 p-2 lg:rounded-full') }}
>
    <div class="grid grid-cols-1 gap-1 md:grid-cols-2 lg:flex lg:items-center lg:gap-0">
        <div class="flex items-center gap-3 rounded-2xl px-4 py-2.5 lg:flex-1 lg:rounded-none lg:border-r lg:border-ink-border">
            <x-icon name="map-pin" class="h-4 w-4 text-ink/70" />
            <div class="flex w-full min-w-0 flex-col">
                <label for="hero-city" class="text-[10px] font-medium uppercase tracking-[0.08em] text-ink/65">City</label>
                <x-city-picker
                    :cities="$cities"
                    :value="$city"
                    id="hero-city"
                    placeholder="All cities — type to search"
                    input-class="w-full truncate bg-transparent text-sm font-medium placeholder:font-normal placeholder:text-ink/45 focus:outline-none"
                />
            </div>
        </div>

        <label class="flex items-center gap-3 rounded-2xl px-4 py-2.5 lg:flex-[1.2] lg:rounded-none lg:border-r lg:border-ink-border">
            <x-icon name="compass" class="h-4 w-4 text-ink/70" />
            <span class="flex w-full min-w-0 flex-col">
                <span class="text-[10px] font-medium uppercase tracking-[0.08em] text-ink/65">Event or Venue</span>
                <input
                    type="text"
                    name="q"
                    value="{{ $query }}"
                    placeholder="Fortress, old bazaar, festival..."
                    autocomplete="off"
                    class="w-full bg-transparent text-sm placeholder:text-ink/45 focus:outline-none"
                >
            </span>
        </label>

        <label class="flex items-center gap-3 rounded-2xl px-4 py-2.5 lg:flex-1 lg:rounded-none">
            <x-icon name="calendar" class="h-4 w-4 text-ink/70" />
            <span class="flex w-full min-w-0 flex-col">
                <span class="text-[10px] font-medium uppercase tracking-[0.08em] text-ink/65">Date</span>
                <input
                    type="date"
                    name="date"
                    value="{{ $date }}"
                    min="{{ now()->toDateString() }}"
                    class="w-full min-w-0 cursor-pointer bg-transparent text-sm focus:outline-none"
                >
            </span>
        </label>

        <div class="flex items-center md:px-2 md:py-1 lg:shrink-0 lg:py-0 lg:pl-2 lg:pr-0">
            <x-ui.button type="submit" size="lg" class="w-full lg:w-auto">
                <x-icon name="search" class="h-4 w-4" />
                <span>Search</span>
            </x-ui.button>
        </div>
    </div>
</form>
