@php
    $filters = [
        'all' => 'All',
        'pending' => 'Pending',
        'confirmed' => 'Confirmed',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];

    $statusParam = request()->query('status');
    $status = is_string($statusParam) && array_key_exists($statusParam, $filters) ? $statusParam : 'all';

    $searchParam = request()->query('q');
    $search = is_string($searchParam) ? trim($searchParam) : '';

    $bookings = $bookingsQuery()
        ->when($status !== 'all', fn ($query) => $query->where('bookings.status', $status))
        ->when($search !== '', function ($query) use ($search, $db) {
            $like = '%'.$search.'%';
            // PostgreSQL's LIKE is case-sensitive; ILIKE is its case-insensitive twin.
            $op = $db->connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

            $query->where(function ($inner) use ($like, $op) {
                $inner->where('travelers.name', $op, $like)
                    ->orWhere('travelers.email', $op, $like)
                    ->orWhere('tours.title', $op, $like)
                    ->orWhere('venues_events.name', $op, $like)
                    ->orWhere('bookings.booking_date', $op, $like);
            });
        })
        // Upcoming first (soonest on top), then past bookings (most recent on top).
        ->orderByRaw('CASE WHEN bookings.booking_date >= ? THEN 0 ELSE 1 END', [$todayStr])
        ->orderByRaw('CASE WHEN bookings.booking_date >= ? THEN bookings.booking_date END ASC', [$todayStr])
        ->orderByDesc('bookings.booking_date')
        ->orderBy('bookings.start_time')
        ->paginate(15)
        ->withQueryString();
@endphp

<x-guide.page-heading eyebrow="Reservations" heading="Bookings">
    @foreach ($filters as $key => $label)
        <a
            href="{{ $tabUrl('bookings', array_filter(['status' => $key === 'all' ? null : $key, 'q' => $search ?: null])) }}"
            @class([
                'rounded-full border px-3 py-1 text-[11px] font-medium transition-colors',
                'border-ink bg-ink text-cream-canvas' => $status === $key,
                'border-ink-border-strong bg-cream-1 hover:bg-cream-4' => $status !== $key,
            ])
            @if ($status === $key) aria-current="true" @endif
        >{{ $label }}</a>
    @endforeach
</x-guide.page-heading>

@if ($search !== '')
    <p class="mt-4 text-sm text-ink/70">
        Results for “{{ $search }}” ·
        <a href="{{ $tabUrl('bookings', array_filter(['status' => $status === 'all' ? null : $status])) }}" class="link-underline font-medium">Clear search</a>
    </p>
@endif

<div class="mt-6 overflow-x-auto border border-ink-border bg-cream-1">
    <table class="w-full min-w-[820px] text-left text-sm">
        <thead class="border-b border-ink-border bg-cream-2 text-[10px] uppercase tracking-[0.1em] text-ink/70">
            <tr>
                <th scope="col" class="px-4 py-3.5 font-medium">Guest</th>
                <th scope="col" class="px-4 py-3.5 font-medium">Tour or event</th>
                <th scope="col" class="px-4 py-3.5 font-medium">Date</th>
                <th scope="col" class="px-4 py-3.5 font-medium">Guests</th>
                <th scope="col" class="px-4 py-3.5 font-medium">Price</th>
                <th scope="col" class="px-4 py-3.5 font-medium">Status</th>
                <th scope="col" class="px-4 py-3.5 text-right font-medium">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($bookings as $booking)
                <tr class="border-b border-ink-border last:border-b-0">
                    <td class="px-4 py-3.5 align-middle">
                        <p class="text-[13px]">{{ $booking->traveler_name }}</p>
                        <p class="text-[11px] text-ink/55">{{ $booking->traveler_email }}</p>
                    </td>
                    <td class="max-w-[220px] px-4 py-3.5 align-middle text-[13px] leading-snug">{{ $booking->tour_title ?? $booking->venue_event_name ?? 'Custom booking' }}</td>
                    <td class="whitespace-nowrap px-4 py-3.5 align-middle text-[13px] tabular-nums">{{ $booking->booking_date }} · {{ $hhmm($booking->start_time) }}</td>
                    <td class="px-4 py-3.5 align-middle text-[13px] tabular-nums">{{ $booking->guests }}</td>
                    <td class="px-4 py-3.5 align-middle text-[13px] tabular-nums">{{ $money($booking->price_total, $booking->currency) }}</td>
                    <td class="px-4 py-3.5 align-middle"><x-guide.status-badge :status="$booking->status" /></td>
                    <td class="px-4 py-3.5 text-right align-middle">
                        @if ($booking->status === 'pending')
                            <div class="flex justify-end gap-2">
                                <form method="POST" action="{{ route('guide.bookings.accept', $booking->id) }}">
                                    @csrf
                                    <x-ui.button type="submit" size="sm">Accept</x-ui.button>
                                </form>
                                <form method="POST" action="{{ route('guide.bookings.decline', $booking->id) }}">
                                    @csrf
                                    <x-ui.button type="submit" size="sm" variant="outline">Decline</x-ui.button>
                                </form>
                            </div>
                        @else
                            <span class="text-ink/40" aria-label="No actions">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-4 py-12 text-center text-sm text-ink/60">
                        {{ $search !== '' ? 'No bookings match your search.' : 'No bookings here yet.' }}
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('guide.partials.pager', ['paginator' => $bookings])
