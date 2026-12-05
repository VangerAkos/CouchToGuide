@php
    $monthParam = request()->query('month');
    $month = is_string($monthParam) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $monthParam)
        ? \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $monthParam.'-01')->startOfDay()
        : $now->copy()->startOfMonth();

    $monthStart = $month->copy()->startOfMonth();
    $monthEnd = $month->copy()->endOfMonth();

    $dateParam = request()->query('date');
    $selected = is_string($dateParam) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateParam) && strtotime($dateParam)
        ? \Illuminate\Support\Carbon::parse($dateParam)->startOfDay()
        : ($now->between($monthStart, $monthEnd) ? $now->copy()->startOfDay() : $monthStart->copy());

    if (! $selected->between($monthStart, $monthEnd)) {
        $selected = $monthStart->copy();
    }

    $selectedStr = $selected->toDateString();

    $monthBookings = $bookingsQuery()
        ->whereIn('bookings.status', ['pending', 'confirmed', 'completed'])
        ->whereBetween('bookings.booking_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
        ->orderBy('bookings.start_time')
        ->get()
        ->groupBy(fn ($booking) => substr((string) $booking->booking_date, 0, 10));

    $monthSlots = $db->table('availability_slots')
        ->where('guide_id', $guide->id)
        ->whereBetween('date', [$monthStart->toDateString(), $monthEnd->toDateString()])
        ->orderBy('start_time')
        ->get()
        ->groupBy(fn ($slot) => substr((string) $slot->date, 0, 10));

    // The guide's usual start times = every distinct start time they have ever offered.
    $standardTimes = $db->table('availability_slots')
        ->where('guide_id', $guide->id)
        ->distinct()
        ->orderBy('start_time')
        ->pluck('start_time')
        ->map(fn ($time) => $hhmm($time))
        ->unique()
        ->values();

    $selectedSlots = ($monthSlots[$selectedStr] ?? collect())->keyBy(fn ($slot) => $hhmm($slot->start_time));
    $selectedBookings = $monthBookings[$selectedStr] ?? collect();

    // Grid: Monday-first weeks covering the month.
    $leadingBlanks = $monthStart->dayOfWeekIso - 1;
    $days = collect(range(1, $monthEnd->day))->map(fn (int $day) => $monthStart->copy()->day($day));

    $prevMonth = $monthStart->copy()->subMonthNoOverflow()->format('Y-m');
    $nextMonth = $monthStart->copy()->addMonthNoOverflow()->format('Y-m');
@endphp

<x-guide.page-heading eyebrow="Schedule" heading="Calendar & Availability" />

<div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-[1.75fr_1fr]">
    <x-ui.card :padded="false" class="p-5">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-ink-border pb-4">
            <div class="flex items-center gap-2">
                <a href="{{ $tabUrl('calendar', ['month' => $prevMonth]) }}" class="inline-flex h-7 w-7 items-center justify-center rounded-full border border-ink-border-strong hover:bg-cream-4" aria-label="Previous month">
                    <x-icon name="chevron-left" class="h-3.5 w-3.5" />
                </a>
                <h2 class="min-w-[130px] text-center text-base font-normal">{{ $monthStart->format('F Y') }}</h2>
                <a href="{{ $tabUrl('calendar', ['month' => $nextMonth]) }}" class="inline-flex h-7 w-7 items-center justify-center rounded-full border border-ink-border-strong hover:bg-cream-4" aria-label="Next month">
                    <x-icon name="chevron-right" class="h-3.5 w-3.5" />
                </a>
            </div>
            <div class="flex items-center gap-4 text-[10px] text-ink/70">
                <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 bg-ink"></span> Booked</span>
                <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 border border-ink-border-strong bg-cream-4"></span> Blocked</span>
            </div>
        </div>

        <div class="mt-4 grid grid-cols-7 gap-1.5 text-center text-[10px] uppercase tracking-[0.08em] text-ink/60">
            @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $weekday)
                <span class="py-1">{{ $weekday }}</span>
            @endforeach
        </div>

        <div class="mt-1 grid grid-cols-7 gap-1.5">
            @for ($i = 0; $i < $leadingBlanks; $i++)
                <span aria-hidden="true"></span>
            @endfor

            @foreach ($days as $day)
                @php
                    $key = $day->toDateString();
                    $dayBookings = $monthBookings[$key] ?? collect();
                    $isBooked = $dayBookings->isNotEmpty();
                    $isPast = $day->lt($now->copy()->startOfDay());
                    $isBlocked = ! $isBooked && ! $isPast && ($monthSlots[$key] ?? collect())->isEmpty();
                    $isSelected = $key === $selectedStr;
                @endphp
                <a
                    href="{{ $tabUrl('calendar', ['month' => $monthStart->format('Y-m'), 'date' => $key]) }}"
                    @class([
                        'flex min-h-[50px] flex-col justify-between border p-1.5 text-left text-[10px] transition-colors sm:min-h-[52px]',
                        'border-ink bg-ink text-cream-canvas' => $isBooked,
                        'border-ink-border bg-cream-4 text-ink/45' => $isBlocked,
                        'border-ink-border bg-cream-3 text-ink/45' => $isPast && ! $isBooked,
                        'border-ink-border bg-cream-3 hover:border-ink/40' => ! $isBooked && ! $isBlocked && ! $isPast,
                        'outline-2 outline-offset-1 outline-ink' => $isSelected,
                    ])
                    @if ($isSelected) aria-current="date" @endif
                    aria-label="{{ $day->format('F j') }}{{ $isBooked ? ', '.$dayBookings->count().' booked' : '' }}{{ $isBlocked ? ', blocked' : '' }}"
                >
                    <span @class(['tabular-nums', 'font-semibold' => $day->isSameDay($now)])>{{ $day->day }}</span>
                    @if ($isBooked)
                        <span class="self-start rounded-full bg-cream-1 px-1.5 py-px text-[9px] font-medium text-ink tabular-nums">
                            {{ $hhmm($dayBookings->first()->start_time) }}{{ $dayBookings->count() > 1 ? ' +'.($dayBookings->count() - 1) : '' }}
                        </span>
                    @elseif ($isBlocked)
                        <span class="text-[9px]">Off</span>
                    @endif
                </a>
            @endforeach
        </div>
    </x-ui.card>

    <x-ui.card tone="tone4" :padded="false" class="self-start p-5">
        @php $selectedIsPast = $selected->lt($now->copy()->startOfDay()); @endphp

        <form method="POST" action="{{ route('guide.availability.save') }}">
            @csrf
            <input type="hidden" name="date" value="{{ $selectedStr }}">

            <p class="text-[10px] font-medium uppercase tracking-[0.1em] text-ink/65">Selected: {{ $selected->format('M j, Y') }}</p>
            <h2 class="mt-1 text-base font-normal">Set availability</h2>
            <p class="mt-2 text-[11px] leading-relaxed text-ink/70">Pick a day in the calendar, then tick the start times you can meet travelers that day. Untick everything to block the day.</p>

            <fieldset class="mt-5" @disabled($selectedIsPast)>
                <legend class="text-[10px] font-medium uppercase tracking-[0.1em] text-ink/65">Standard meeting slots</legend>
                @if ($standardTimes->isEmpty())
                    <p class="mt-2 text-xs text-ink/60">No meeting slots added yet. Add your first start time below.</p>
                @else
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        @foreach ($standardTimes as $time)
                            @php
                                $slot = $selectedSlots[$time] ?? null;
                                $slotBooked = $slot && $slot->is_booked;
                            @endphp
                            <label
                                title="{{ $slotBooked ? 'Already booked' : '' }}"
                                class="cursor-pointer rounded-full border border-ink-border-strong bg-cream-1 px-3 py-1 text-[11px] font-medium tabular-nums transition-colors hover:border-ink/40 has-[:checked]:border-ink has-[:checked]:bg-ink has-[:checked]:text-cream-canvas has-[:disabled]:cursor-not-allowed has-[:disabled]:opacity-60 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-ink"
                            >
                                <input type="checkbox" name="times[]" value="{{ $time }}" class="sr-only" @checked($slot) @disabled($slotBooked)>
                                {{ $time }}
                            </label>
                        @endforeach
                    </div>
                @endif

                <label for="new-time" class="mt-4 block text-[10px] font-medium uppercase tracking-[0.1em] text-ink/65">Add another start time</label>
                <input id="new-time" type="time" name="new_time" class="mt-2 border border-ink-border-strong bg-cream-canvas px-3 py-1.5 text-[13px] tabular-nums focus:border-ink focus:outline-none">
            </fieldset>

            @if ($selectedBookings->isNotEmpty())
                <div class="mt-5 border-t border-ink-border pt-4">
                    <p class="text-[10px] font-medium uppercase tracking-[0.1em] text-ink/65">Booked this day</p>
                    <ul class="mt-2 space-y-2">
                        @foreach ($selectedBookings as $booking)
                            <li class="text-[11px] leading-snug">
                                <span class="font-medium tabular-nums">{{ $hhmm($booking->start_time) }}</span> ·
                                {{ $booking->traveler_name }} ·
                                <span class="text-ink/70">{{ $booking->tour_title ?? $booking->venue_event_name ?? 'Custom booking' }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="mt-5 border-t border-ink-border pt-5">
                @if ($selectedIsPast)
                    <p class="text-[11px] text-ink/60">This day is in the past and can't be changed.</p>
                @else
                    <x-ui.button type="submit" class="w-full">Save availability</x-ui.button>
                @endif
            </div>
        </form>
    </x-ui.card>
</div>
