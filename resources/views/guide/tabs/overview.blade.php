@php
    $upcoming = $db->table('bookings')
        ->where('guide_id', $guide->id)
        ->whereIn('status', ['pending', 'confirmed'])
        ->where('booking_date', '>=', $todayStr);

    $upcomingCount = (clone $upcoming)->count();
    $nextDate = (clone $upcoming)->min('booking_date');

    // Net earnings (price minus platform commission) of confirmed + completed bookings, last 6 months.
    $months = collect(range(5, 0))->map(fn (int $back) => $now->copy()->startOfMonth()->subMonthsNoOverflow($back));

    $monthlyNet = $db->table('bookings')
        ->where('guide_id', $guide->id)
        ->whereIn('status', ['confirmed', 'completed'])
        ->whereBetween('booking_date', [$months->first()->toDateString(), $now->copy()->endOfMonth()->toDateString()])
        ->get(['booking_date', 'price_total', 'commission_amount'])
        ->groupBy(fn ($row) => substr((string) $row->booking_date, 0, 7))
        ->map(fn ($rows) => $rows->sum(fn ($row) => (float) $row->price_total - (float) $row->commission_amount));

    $series = $months->map(fn ($month) => [
        'label' => $month->format('M'),
        'value' => round((float) ($monthlyNet[$month->format('Y-m')] ?? 0), 2),
    ]);

    $seriesMax = max(1, $series->max('value'));
    $seriesTotal = $series->sum('value');
    $thisMonth = $series->last()['value'];
    $lastMonth = $series->get($series->count() - 2)['value'];
    $change = $lastMonth > 0 ? round(($thisMonth - $lastMonth) / $lastMonth * 100) : null;

    $nextTours = $bookingsQuery()
        ->whereIn('bookings.status', ['pending', 'confirmed'])
        ->where('bookings.booking_date', '>=', $todayStr)
        ->orderBy('bookings.booking_date')
        ->orderBy('bookings.start_time')
        ->limit(4)
        ->get();
@endphp

<x-guide.page-heading
    :eyebrow="'Guide overview'.($guide->city_name ? ' · '.$guide->city_name : '')"
    :heading="'Welcome back, '.$user->name"
>
    <x-ui.button size="sm" :href="$tabUrl('tours', ['new' => 1])">
        <x-icon name="plus" class="h-3.5 w-3.5" />
        Add new tour
    </x-ui.button>
</x-guide.page-heading>

{{-- Stat tiles --}}
<div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-ui.card :padded="false" class="p-5">
        <div class="flex items-start justify-between">
            <p class="text-[10px] font-medium uppercase tracking-[0.1em] text-ink/70">Upcoming bookings</p>
            <x-icon name="calendar" class="h-3.5 w-3.5 text-ink/60" />
        </div>
        <p class="mt-4 text-2xl font-light tabular-nums">{{ $upcomingCount }}</p>
        <p class="mt-1 text-xs text-ink/65">
            {{ $nextDate ? 'Next walk on '.\Illuminate\Support\Carbon::parse($nextDate)->format('M j') : 'Nothing scheduled yet' }}
        </p>
    </x-ui.card>

    <x-ui.card :padded="false" class="p-5">
        <div class="flex items-start justify-between">
            <p class="text-[10px] font-medium uppercase tracking-[0.1em] text-ink/70">This month's earnings</p>
            <x-icon name="euro" class="h-3.5 w-3.5 text-ink/60" />
        </div>
        <p class="mt-4 text-2xl font-light tabular-nums">{{ $money($thisMonth) }}</p>
        <p class="mt-1 text-xs text-ink/65">
            @if ($change !== null)
                {{ $change >= 0 ? '+' : '' }}{{ $change }}% vs {{ $months->get(4)->format('F') }}
            @else
                After platform commission
            @endif
        </p>
    </x-ui.card>

    <x-ui.card :padded="false" class="p-5">
        <div class="flex items-start justify-between">
            <p class="text-[10px] font-medium uppercase tracking-[0.1em] text-ink/70">Average rating</p>
            <x-icon name="star" class="h-3.5 w-3.5 text-ink/60" />
        </div>
        <p class="mt-4 text-2xl font-light tabular-nums">{{ (int) $guide->review_count > 0 ? number_format((float) $guide->rating_avg, 2) : '—' }}</p>
        <p class="mt-1 text-xs text-ink/65">{{ (int) $guide->review_count }} verified {{ \Illuminate\Support\Str::plural('review', (int) $guide->review_count) }}</p>
    </x-ui.card>

    <x-ui.card tone="tone4" :padded="false" class="p-5">
        <div class="flex items-start justify-between">
            <p class="text-[10px] font-medium uppercase tracking-[0.1em] text-ink/70">Response rate</p>
            <x-icon name="message-square" class="h-3.5 w-3.5 text-ink/60" />
        </div>
        <p class="mt-4 text-2xl font-light tabular-nums">{{ $guide->response_rate !== null ? rtrim(rtrim(number_format((float) $guide->response_rate, 2), '0'), '.').'%' : '—' }}</p>
        <p class="mt-1 text-xs text-ink/65">{{ $guide->response_rate !== null ? 'Of traveler messages answered' : 'Not enough messages yet' }}</p>
    </x-ui.card>
</div>

<div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-[1.35fr_1fr]">
    {{-- 6-month revenue --}}
    <x-ui.card :padded="false" class="p-5">
        <div class="flex items-start justify-between gap-4 border-b border-ink-border pb-4">
            <div>
                <p class="text-[10px] font-medium uppercase tracking-[0.1em] text-ink/70">6-month revenue</p>
                <h2 class="mt-1 text-base font-normal">Monthly in-person earnings</h2>
            </div>
            <p class="whitespace-nowrap pt-4 text-xs font-medium tabular-nums">{{ $money($seriesTotal) }} total</p>
        </div>

        <div class="mt-10 grid grid-cols-6 items-end gap-3 border-b border-ink-border px-2 pb-0 sm:gap-5" role="img" aria-label="Net earnings per month: {{ $series->map(fn ($p) => $p['label'].' '.$money($p['value']))->implode(', ') }}">
            @foreach ($series as $point)
                <div class="flex flex-col items-center">
                    <span class="mb-1.5 text-[10px] tabular-nums text-ink/75">{{ $money($point['value']) }}</span>
                    <div class="relative flex h-[120px] w-full max-w-9 flex-col justify-end bg-cream-4">
                        <div class="w-full bg-ink" style="height: {{ round($point['value'] / $seriesMax * 100, 1) }}%"></div>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-2 grid grid-cols-6 gap-3 px-2 sm:gap-5">
            @foreach ($series as $point)
                <span class="text-center text-[10px] text-ink/65">{{ $point['label'] }}</span>
            @endforeach
        </div>
    </x-ui.card>

    {{-- Next tours --}}
    <x-ui.card :padded="false" class="p-5">
        <div class="flex items-center justify-between border-b border-ink-border pb-4">
            <h2 class="text-base font-normal">Next tours</h2>
            <a href="{{ $tabUrl('bookings') }}" class="text-[11px] font-medium link-underline">Manage all</a>
        </div>

        @forelse ($nextTours as $booking)
            <div class="border-b border-ink-border py-4 last:border-b-0">
                <div class="flex items-start justify-between gap-3">
                    <p class="text-sm">{{ $booking->traveler_name }}</p>
                    <x-guide.status-badge :status="$booking->status" />
                </div>
                <p class="mt-1 text-[11px] text-ink/75">{{ $booking->tour_title ?? $booking->venue_event_name ?? 'Custom booking' }}</p>
                <p class="mt-1 text-[11px] tabular-nums text-ink/60">
                    {{ $booking->booking_date }} · {{ $hhmm($booking->start_time) }} · {{ $booking->guests }} {{ \Illuminate\Support\Str::plural('guest', (int) $booking->guests) }} · {{ $money($booking->price_total, $booking->currency) }}
                </p>
            </div>
        @empty
            <p class="py-10 text-center text-sm text-ink/60">No upcoming tours yet.</p>
        @endforelse
    </x-ui.card>
</div>
