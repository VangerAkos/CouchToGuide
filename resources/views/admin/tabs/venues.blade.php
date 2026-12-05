@php
    $editParam = request()->query('edit');
    $editing = is_string($editParam) && ctype_digit($editParam)
        ? $db->table('venues_events')->where('id', (int) $editParam)->first()
        : null;
    $showForm = $editing !== null || request()->query('new') !== null || old('name') !== null;
    $input = 'mt-2 w-full border border-ink-border-strong bg-cream-canvas px-3 py-2.5 text-[13px] focus:border-ink focus:outline-none';
    $label = 'text-[10px] font-medium uppercase tracking-[0.1em] text-ink/65';

    $filters = ['all' => 'All', 'event' => 'Events', 'venue' => 'Venues'];
    $typeParam = request()->query('type');
    $type = is_string($typeParam) && array_key_exists($typeParam, $filters) ? $typeParam : 'all';

    $qParam = request()->query('q');
    $search = is_string($qParam) ? trim($qParam) : '';
    $like = $db->connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

    if ($showForm) {
        $allCities = $db->table('cities')->orderBy('name')->get(['id', 'name', 'country']);
    } else {
        $venues = $db->table('venues_events')
            ->join('cities', 'cities.id', '=', 'venues_events.city_id')
            ->select('venues_events.*', 'cities.name as city_name')
            ->selectSub(
                $db->table('tours')->selectRaw('COUNT(*)')->whereColumn('tours.venue_event_id', 'venues_events.id'),
                'tours_count'
            )
            ->when($type !== 'all', fn ($query) => $query->where('venues_events.type', $type))
            ->when($search !== '', fn ($query) => $query->where(fn ($inner) => $inner
                ->where('venues_events.name', $like, '%'.$search.'%')
                ->orWhere('cities.name', $like, '%'.$search.'%')))
            ->orderByDesc('venues_events.is_featured')
            ->orderBy('venues_events.name')
            ->paginate(15)
            ->withQueryString();
    }
@endphp

@if ($showForm)
    <x-guide.page-heading eyebrow="Catalog" heading="{{ $editing ? 'Edit event or venue' : 'Add event or venue' }}">
        <x-ui.button size="sm" variant="outline" :href="$tabUrl('venues')">Cancel</x-ui.button>
    </x-guide.page-heading>

    <x-ui.card :padded="false" class="mt-6 max-w-[640px] p-6">
        <form method="POST" action="{{ $editing ? route('admin.venues.update', $editing->id) : route('admin.venues.store') }}" class="space-y-4">
            @csrf

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="venue-city" class="{{ $label }}">City</label>
                    <select id="venue-city" name="city_id" required class="{{ $input }}">
                        <option value="">Select a city</option>
                        @foreach ($allCities as $city)
                            <option value="{{ $city->id }}" @selected((string) old('city_id', $editing->city_id ?? null) === (string) $city->id)>{{ $city->name }}, {{ $city->country }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="venue-type" class="{{ $label }}">Type</label>
                    <select id="venue-type" name="type" required class="{{ $input }}">
                        <option value="event" @selected(old('type', $editing->type ?? 'event') === 'event')>Event</option>
                        <option value="venue" @selected(old('type', $editing->type ?? null) === 'venue')>Venue</option>
                    </select>
                </div>
            </div>

            <div>
                <label for="venue-name" class="{{ $label }}">Name</label>
                <input id="venue-name" type="text" name="name" value="{{ old('name', $editing->name ?? null) }}" required maxlength="255" class="{{ $input }}">
            </div>

            <div>
                <label for="venue-description" class="{{ $label }}">Description</label>
                <textarea id="venue-description" name="description" rows="5" maxlength="5000" class="{{ $input }} resize-y leading-relaxed">{{ old('description', $editing->description ?? null) }}</textarea>
            </div>

            <div>
                <label for="venue-address" class="{{ $label }}">Address</label>
                <input id="venue-address" type="text" name="address" value="{{ old('address', $editing->address ?? null) }}" maxlength="255" class="{{ $input }}">
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="venue-start" class="{{ $label }}">Start date</label>
                    <input id="venue-start" type="date" name="start_date" value="{{ old('start_date', $editing && $editing->start_date ? substr((string) $editing->start_date, 0, 10) : null) }}" class="{{ $input }} tabular-nums">
                </div>
                <div>
                    <label for="venue-end" class="{{ $label }}">End date</label>
                    <input id="venue-end" type="date" name="end_date" value="{{ old('end_date', $editing && $editing->end_date ? substr((string) $editing->end_date, 0, 10) : null) }}" class="{{ $input }} tabular-nums">
                </div>
            </div>
            <p class="-mt-2 text-[11px] text-ink/60">Dates are for events only. Venues are open year-round and any dates are ignored.</p>

            <div>
                <label for="venue-schedule" class="{{ $label }}">Schedule</label>
                <input id="venue-schedule" type="text" name="schedule_note" value="{{ old('schedule_note', $editing->schedule_note ?? null) }}" maxlength="255" placeholder="Daily · 18:00 – 22:00" class="{{ $input }}">
                <p class="mt-1.5 text-[11px] text-ink/60">Shown to travelers; optional</p>
            </div>

            <div>
                <label for="venue-image" class="{{ $label }}">Image URL</label>
                <input id="venue-image" type="url" name="image_url" value="{{ old('image_url', $editing->image_url ?? null) }}" maxlength="255" placeholder="https://…" class="{{ $input }}">
            </div>

            <label class="flex items-center gap-2 text-[13px]">
                <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $editing ? (bool) $editing->is_featured : false))>
                Feature this listing
            </label>

            <x-ui.button type="submit" class="mt-2">{{ $editing ? 'Save changes' : 'Add listing' }}</x-ui.button>
        </form>
    </x-ui.card>

    @if ($editing)
        <x-ui.card :padded="false" class="mt-4 max-w-[640px] p-6">
            <form method="POST" action="{{ route('admin.venues.destroy', $editing->id) }}" class="flex flex-wrap items-center gap-4">
                @csrf
                <x-ui.button type="submit" size="sm" variant="outline">Delete listing</x-ui.button>
                <p class="text-[11px] text-ink/60">Only listings without tours or bookings can be deleted.</p>
            </form>
        </x-ui.card>
    @endif
@else
    <x-guide.page-heading eyebrow="Catalog" heading="Events & Venues">
        @foreach ($filters as $key => $text)
            <a
                href="{{ $tabUrl('venues', $key === 'all' ? [] : ['type' => $key]) }}"
                @class([
                    'rounded-full border px-3 py-1 text-[11px] font-medium transition-colors',
                    'border-ink bg-ink text-cream-canvas' => $type === $key,
                    'border-ink-border-strong bg-cream-1 hover:bg-cream-4' => $type !== $key,
                ])
                @if ($type === $key) aria-current="true" @endif
            >{{ $text }}</a>
        @endforeach
        <x-ui.button size="sm" :href="$tabUrl('venues', ['new' => 1])">
            <x-icon name="plus" class="h-3.5 w-3.5" />
            Add event or venue
        </x-ui.button>
    </x-guide.page-heading>

    <form method="GET" action="{{ route('dashboard') }}" role="search" class="mt-6 flex max-w-[420px] items-center gap-2">
        <input type="hidden" name="tab" value="venues">
        @if ($type !== 'all')
            <input type="hidden" name="type" value="{{ $type }}">
        @endif
        <label for="venue-search" class="sr-only">Search events and venues</label>
        <input id="venue-search" type="search" name="q" value="{{ $search }}" placeholder="Search by name or city…" class="h-[34px] w-full rounded-full border border-ink-border-strong bg-cream-1 px-4 text-xs placeholder:text-ink/50 focus:border-ink focus:outline-none">
        <x-ui.button size="sm" variant="outline" type="submit">Search</x-ui.button>
    </form>

    <div class="mt-4 overflow-x-auto border border-ink-border bg-cream-1">
        <table class="w-full min-w-[820px] lg:min-w-0 text-left text-sm">
            <thead class="border-b border-ink-border bg-cream-2 text-[10px] uppercase tracking-[0.1em] text-ink/70">
                <tr>
                    <th scope="col" class="px-4 py-3.5 font-medium">Name</th>
                    <th scope="col" class="px-4 py-3.5 font-medium">City</th>
                    <th scope="col" class="px-4 py-3.5 font-medium">Type</th>
                    <th scope="col" class="px-4 py-3.5 font-medium">Schedule</th>
                    <th scope="col" class="px-4 py-3.5 font-medium">Tours</th>
                    <th scope="col" class="px-4 py-3.5 text-right font-medium">Featured</th>
                    <th scope="col" class="px-4 py-3.5 text-right font-medium">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($venues as $venue)
                    <tr class="border-b border-ink-border last:border-b-0">
                        <td class="max-w-[260px] px-4 py-3.5 align-middle text-[13px] leading-snug">{{ $venue->name }}</td>
                        <td class="px-4 py-3.5 align-middle text-[13px]">{{ $venue->city_name }}</td>
                        <td class="px-4 py-3.5 align-middle text-[13px]">{{ ucfirst($venue->type) }}</td>
                        <td class="whitespace-nowrap px-4 py-3.5 align-middle text-[13px] tabular-nums">
                            @if (! empty($venue->schedule_note ?? null))
                                {{ $venue->schedule_note }}
                            @elseif ($venue->type === 'event' && $venue->start_date)
                                {{ substr((string) $venue->start_date, 0, 10) }}@if ($venue->end_date && substr((string) $venue->end_date, 0, 10) !== substr((string) $venue->start_date, 0, 10)) – {{ substr((string) $venue->end_date, 0, 10) }}@endif
                            @else
                                Open year-round
                            @endif
                        </td>
                        <td class="px-4 py-3.5 align-middle text-[13px] tabular-nums">{{ $venue->tours_count }}</td>
                        <td class="px-4 py-3.5 text-right align-middle">
                            <form method="POST" action="{{ route('admin.venues.featured', $venue->id) }}" class="flex justify-end">
                                @csrf
                                <input type="hidden" name="is_featured" value="{{ $venue->is_featured ? 0 : 1 }}">
                                <x-ui.button
                                    type="submit"
                                    size="sm"
                                    :variant="$venue->is_featured ? 'primary' : 'outline'"
                                    title="{{ $venue->is_featured ? 'Featured. Click to make this listing standard.' : 'Standard listing. Click to feature it.' }}"
                                >{{ $venue->is_featured ? 'Featured' : 'Standard' }}</x-ui.button>
                            </form>
                        </td>
                        <td class="px-4 py-3.5 text-right align-middle">
                            <x-ui.button size="sm" variant="outline" :href="$tabUrl('venues', ['edit' => $venue->id])">Edit</x-ui.button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-12 text-center text-sm text-ink/60">No events or venues here yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('guide.partials.pager', ['paginator' => $venues])
@endif
