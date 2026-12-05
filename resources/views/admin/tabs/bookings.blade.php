@php
    $filters = [
        'all' => 'All',
        'confirmed' => 'Confirmed',
        'pending' => 'Pending',
        'completed' => 'Completed',
        'disputed' => 'Disputed',
        'refunded' => 'Refunded',
        'cancelled' => 'Cancelled',
    ];

    $statusParam = request()->query('status');
    $status = is_string($statusParam) && array_key_exists($statusParam, $filters) ? $statusParam : 'all';

    $bookings = $db->table('bookings')
        ->join('users as travelers', 'travelers.id', '=', 'bookings.traveler_id')
        ->join('guide_data', 'guide_data.id', '=', 'bookings.guide_id')
        ->join('users as guides', 'guides.id', '=', 'guide_data.user_id')
        ->leftJoin('cities', 'cities.id', '=', 'guide_data.city_id')
        ->leftJoin('tours', 'tours.id', '=', 'bookings.tour_id')
        ->leftJoin('venues_events', 'venues_events.id', '=', 'bookings.venue_event_id')
        ->select(
            'bookings.id',
            'bookings.booking_date',
            'bookings.start_time',
            'bookings.price_total',
            'bookings.currency',
            'bookings.status',
            'travelers.name as traveler_name',
            'travelers.email as traveler_email',
            'guides.name as guide_name',
            'cities.name as city_name',
            'tours.title as tour_title',
            'venues_events.name as venue_event_name'
        )
        ->when($status !== 'all', fn ($query) => $query->where('bookings.status', $status))
        ->when($search !== '', function ($query) use ($search, $likeOp) {
            $like = '%'.$search.'%';

            $query->where(function ($inner) use ($like, $likeOp) {
                $inner->where('travelers.name', $likeOp, $like)
                    ->orWhere('travelers.email', $likeOp, $like)
                    ->orWhere('guides.name', $likeOp, $like)
                    ->orWhere('tours.title', $likeOp, $like)
                    ->orWhere('venues_events.name', $likeOp, $like)
                    ->orWhere('bookings.booking_date', $likeOp, $like);
            });
        })
        ->orderByDesc('bookings.booking_date')
        ->orderByDesc('bookings.start_time')
        ->orderByDesc('bookings.id')
        ->paginate(15)
        ->withQueryString();
@endphp

<x-guide.page-heading eyebrow="Transactions" heading="Bookings">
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
    <table class="w-full min-w-[900px] lg:min-w-0 text-left text-sm">
        <thead class="border-b border-ink-border bg-cream-2 text-[10px] uppercase tracking-[0.1em] text-ink/70">
            <tr>
                <th scope="col" class="px-4 py-3.5 font-medium">Traveler</th>
                <th scope="col" class="px-4 py-3.5 font-medium">Guide</th>
                <th scope="col" class="px-4 py-3.5 font-medium">Experience</th>
                <th scope="col" class="px-4 py-3.5 font-medium">Date</th>
                <th scope="col" class="px-4 py-3.5 font-medium">Amount</th>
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
                    <td class="px-4 py-3.5 align-middle text-[13px]">{{ $booking->guide_name }}</td>
                    <td class="max-w-[220px] px-4 py-3.5 align-middle">
                        <p class="text-[13px] leading-snug">{{ $booking->tour_title ?? $booking->venue_event_name ?? 'Custom booking' }}</p>
                        @if ($booking->city_name)
                            <p class="text-[11px] text-ink/55">{{ $booking->city_name }}</p>
                        @endif
                    </td>
                    <td class="whitespace-nowrap px-4 py-3.5 align-middle text-[13px] tabular-nums">{{ $booking->booking_date }} · {{ $hhmm($booking->start_time) }}</td>
                    <td class="px-4 py-3.5 align-middle text-[13px] tabular-nums">{{ $money($booking->price_total, $booking->currency) }}</td>
                    <td class="px-4 py-3.5 align-middle"><x-guide.status-badge :status="$booking->status" /></td>
                    <td class="px-4 py-3.5 text-right align-middle">
                        @if (in_array($booking->status, ['confirmed', 'completed', 'disputed'], true))
                            <div class="flex justify-end gap-2">
                                @if ($booking->status === 'disputed')
                                    <form method="POST" action="{{ route('admin.bookings.resolve', $booking->id) }}">
                                        @csrf
                                        <x-ui.button type="submit" size="sm">Resolve dispute</x-ui.button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('admin.bookings.refund', $booking->id) }}">
                                    @csrf
                                    <x-ui.button type="submit" size="sm" variant="outline">Refund</x-ui.button>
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
